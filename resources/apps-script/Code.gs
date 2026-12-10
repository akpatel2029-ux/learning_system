/**
 * Learning Curve — Google Sheets Sync Web App (Apps Script)
 * Version: 2026-12 v5
 *
 * Supports:
 *   action=sync           → upsert single row (by id column)
 *   action=delete         → delete row by id
 *   action=clear_and_load → clear sheet + bulk load rows (chunked OK)
 *   action=ping           → health check
 *
 * Sheet prefixes:
 *   U - *   User-side data
 *   A - *   Admin/Staff-side data
 *   C - *   Campus program data
 *
 * Deploy as: Execute as ME, Access: Anyone
 */

// ── Entry points ─────────────────────────────────────────────────────────────

function doPost(e) {
  return handleRequest(e);
}

function doGet(e) {
  // Allow GET for ping/health checks
  var params = e.parameter || {};
  if (params.action === 'ping') {
    return jsonResponse({ ok: true, msg: 'Learning Curve Sheets v5 online', ts: new Date().toISOString() });
  }
  return jsonResponse({ ok: false, error: 'Use POST for data operations. GET only supports action=ping.' });
}

// ── Core handler ─────────────────────────────────────────────────────────────

function handleRequest(e) {
  var lock = LockService.getScriptLock();
  try {
    lock.waitLock(30000);
  } catch (lockErr) {
    return jsonResponse({ ok: false, error: 'Lock timeout — another sync is in progress. Retry in 30s.' });
  }

  try {
    // Parse payload — supports both JSON body and form-encoded
    var payload = {};
    if (e && e.postData) {
      if (e.postData.type === 'application/json') {
        try { payload = JSON.parse(e.postData.contents || '{}'); } catch(je) { payload = {}; }
      } else {
        payload = e.parameter || {};
      }
    } else if (e && e.parameter) {
      payload = e.parameter;
    }

    var action    = String(payload.action || 'sync');
    var sheetName = String(payload.sheet  || '');

    // ── Ping ──────────────────────────────────────────────────────────────
    if (action === 'ping') {
      return jsonResponse({ ok: true, msg: 'Learning Curve Sheets v5 online', ts: new Date().toISOString() });
    }

    if (!sheetName) {
      return jsonResponse({ ok: false, error: 'Missing required field: sheet' });
    }

    var ss    = SpreadsheetApp.getActiveSpreadsheet();
    var sheet = getOrCreateSheet(ss, sheetName);

    // ── Clear + Bulk Load ─────────────────────────────────────────────────
    if (action === 'clear_and_load') {
      var rows = parseRows(payload.rows);

      // Always clear first
      sheet.clearContents();

      if (rows.length === 0) {
        return jsonResponse({ ok: true, sheet: sheetName, rows: 0, action: 'cleared' });
      }

      var headers = Object.keys(rows[0]);
      var matrix  = [headers];

      for (var i = 0; i < rows.length; i++) {
        var row = [];
        for (var j = 0; j < headers.length; j++) {
          var v = rows[i][headers[j]];
          row.push(formatCell(v));
        }
        matrix.push(row);
      }

      sheet.getRange(1, 1, matrix.length, headers.length).setValues(matrix);
      formatHeader(sheet, headers.length);

      return jsonResponse({ ok: true, sheet: sheetName, rows: rows.length, action: 'clear_and_load' });
    }

    // ── Delete row ────────────────────────────────────────────────────────
    if (action === 'delete') {
      var delId   = String(payload.id || '');
      if (!delId) return jsonResponse({ ok: false, error: 'Missing id for delete' });

      var data    = sheet.getDataRange().getValues();
      var deleted = 0;
      for (var rIdx = data.length - 1; rIdx >= 1; rIdx--) {
        if (String(data[rIdx][0]) === delId) {
          sheet.deleteRow(rIdx + 1);
          deleted++;
        }
      }
      return jsonResponse({ ok: true, sheet: sheetName, deleted: deleted, id: delId });
    }

    // ── Upsert single row (default: action=sync) ──────────────────────────
    var clean = {};
    for (var k in payload) {
      if (k !== 'sheet' && k !== 'action') clean[k] = payload[k];
    }
    var keys = Object.keys(clean);
    if (keys.length === 0) {
      return jsonResponse({ ok: false, error: 'No data fields provided for sync' });
    }

    // Ensure header row exists
    if (sheet.getLastRow() === 0) {
      sheet.appendRow(keys);
      formatHeader(sheet, keys.length);
    }

    var sheetData = sheet.getDataRange().getValues();
    var hdrs      = sheetData[0];

    // Merge any new columns that don't exist yet
    for (var ci = 0; ci < keys.length; ci++) {
      if (hdrs.indexOf(keys[ci]) === -1) {
        hdrs.push(keys[ci]);
        sheet.getRange(1, hdrs.length).setValue(keys[ci]).setFontWeight('bold');
      }
    }

    var rowValues = hdrs.map(function(h) { return clean[h] !== undefined ? formatCell(clean[h]) : ''; });
    var targetId  = String(clean.id || '');
    var foundRow  = -1;

    if (targetId) {
      for (var idx = 1; idx < sheetData.length; idx++) {
        if (String(sheetData[idx][0]) === targetId) {
          foundRow = idx + 1;
          break;
        }
      }
    }

    if (foundRow > 0) {
      sheet.getRange(foundRow, 1, 1, hdrs.length).setValues([rowValues]);
      return jsonResponse({ ok: true, sheet: sheetName, action: 'updated', id: targetId });
    } else {
      sheet.appendRow(rowValues);
      return jsonResponse({ ok: true, sheet: sheetName, action: 'inserted', id: targetId });
    }

  } catch (err) {
    return jsonResponse({ ok: false, error: err.message, stack: err.stack });
  } finally {
    lock.releaseLock();
  }
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function getOrCreateSheet(ss, name) {
  var sheet = ss.getSheetByName(name);
  if (!sheet) {
    sheet = ss.insertSheet(name);
  }
  return sheet;
}

function parseRows(rawRows) {
  if (!rawRows) return [];
  if (typeof rawRows === 'string') {
    try { return JSON.parse(rawRows); } catch(e) { return []; }
  }
  if (Array.isArray(rawRows)) return rawRows;
  return [];
}

function formatCell(v) {
  if (v === null || v === undefined) return '';
  if (typeof v === 'boolean')        return v ? 'Yes' : 'No';
  return String(v);
}

function formatHeader(sheet, colCount) {
  if (colCount < 1) return;
  var hRange = sheet.getRange(1, 1, 1, colCount);
  hRange.setFontWeight('bold');
  hRange.setBackground('#1e3a2f');
  hRange.setFontColor('#ffffff');
  hRange.setWrap(false);
}

function jsonResponse(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

// ── Manual trigger: Full DB sync from Apps Script side (optional) ─────────────
// Not used by Laravel — Laravel calls the webhook. This is for manual testing.
function testPing() {
  var result = UrlFetchApp.fetch(ScriptApp.getService().getUrl() + '?action=ping');
  Logger.log(result.getContentText());
}
