/**
 * Learning Curve — Complete Google Sheets Sync (Apps Script Web App)
 * Handles single-row upsert (sync), delete, and chunked bulk clear_and_load
 * across all U - *, A - *, and C - * database sheets.
 */
function doPost(e) {
  var lock = LockService.getScriptLock();
  lock.waitLock(25000);
  try {
    var payload = {};
    if (e.postData && e.postData.type === 'application/json') {
      payload = JSON.parse(e.postData.contents || '{}');
    } else {
      payload = e.parameter || {};
    }

    var sheetName = payload.sheet;
    var action = payload.action || 'sync';
    if (!sheetName) {
      return jsonResponse({ ok: false, error: 'Missing sheet name' });
    }

    var ss = SpreadsheetApp.getActiveSpreadsheet();
    var sheet = ss.getSheetByName(sheetName);
    if (!sheet) {
      sheet = ss.insertSheet(sheetName);
    }

    if (action === 'clear_and_load') {
      var rows = typeof payload.rows === 'string' ? JSON.parse(payload.rows || '[]') : (payload.rows || []);
      sheet.clearContents();
      if (rows.length === 0) {
        return jsonResponse({ ok: true, sheet: sheetName, rows: 0 });
      }
      var headers = Object.keys(rows[0]);
      var matrix = [headers];
      for (var i = 0; i < rows.length; i++) {
        var r = [];
        for (var j = 0; j < headers.length; j++) {
          var v = rows[i][headers[j]];
          r.push(v === null || v === undefined ? '' : v);
        }
        matrix.push(r);
      }
      sheet.getRange(1, 1, matrix.length, headers.length).setValues(matrix);
      sheet.getRange(1, 1, 1, headers.length).setFontWeight('bold');
      return jsonResponse({ ok: true, sheet: sheetName, rows: rows.length });
    }

    if (action === 'delete') {
      var delId = String(payload.id || '');
      var data = sheet.getDataRange().getValues();
      for (var rIdx = data.length - 1; rIdx >= 1; rIdx--) {
        if (String(data[rIdx][0]) === delId) {
          sheet.deleteRow(rIdx + 1);
        }
      }
      return jsonResponse({ ok: true, deleted: delId });
    }

    // Default: upsert single row by 'id'
    var clean = {};
    for (var k in payload) {
      if (k !== 'sheet' && k !== 'action') clean[k] = payload[k];
    }
    var keys = Object.keys(clean);
    if (sheet.getLastRow() === 0) {
      sheet.appendRow(keys);
      sheet.getRange(1, 1, 1, keys.length).setFontWeight('bold');
    }
    var sheetData = sheet.getDataRange().getValues();
    var hdrs = sheetData[0];
    var rowValues = hdrs.map(function (h) { return clean[h] !== undefined ? clean[h] : ''; });
    var targetId = String(clean.id || '');
    var foundRow = -1;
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
    } else {
      sheet.appendRow(rowValues);
    }
    return jsonResponse({ ok: true, sheet: sheetName });
  } catch (err) {
    return jsonResponse({ ok: false, error: err.message });
  } finally {
    lock.releaseLock();
  }
}

function jsonResponse(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}
