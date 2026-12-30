/**
 * Learning Curve — Google Sheets Web App (Apps Script)
 * Version: 2026-12 v7 — Gmail Inbox + Sheets, production-ready
 *
 * Handles ALL 35+ sheets synced by GoogleSheetHelper.php:
 *
 * USER SIDE  (U - *)
 *   U - Users, Enrollments, Task Submissions, Support Tickets, Ticket Replies,
 *   Chat Messages, Certificates, Data Exports, Notes, Bookmarks, Student Feedbacks,
 *   Course Feedbacks
 *
 * ADMIN SIDE (A - *)
 *   A - Courses, Tasks, Announcements, Ads, Staff, Staff Work Logs,
 *   Salary Payments, Finance Accounts, Finance Transactions, Activity Logs,
 *   Mail Logs, Site Settings, Scheduled Payments, Team Collaborations,
 *   Technical Reports
 *
 * CAMPUS SIDE (C - *)
 *   C - Campus Students, Campus Enrollments, Campus Domains, Institute Admins,
 *   College Departments, College Exams, Exam Results, Exam Questions,
 *   Exam Answers, Result Inquiries
 *
 * Actions:
 *   sync           → upsert row by 'id'
 *   delete         → delete row by 'id'
 *   clear_and_load → clear sheet + bulk insert all rows
 *   ping           → health check (GET or POST)
 *
 * Deploy: Execute as ME, Access: Anyone
 */

// ─────────────────────────────────────────────────────────────────────────────
// ENTRY POINTS
// ─────────────────────────────────────────────────────────────────────────────

function doPost(e) {
  return handleRequest(e);
}

function doGet(e) {
  var params = (e && e.parameter) ? e.parameter : {};
  if (params.action === 'ping') {
    return jsonOk({ msg: 'Learning Curve Sheets v7 OK', ts: new Date().toISOString() });
  }

  // ── Inbox GET requests (read_inbox, mark_read) ───────────────────────────
  var job = String(params.job || '').trim().toLowerCase();
  if (job === 'read_inbox') {
    return handleReadInbox(params);
  }
  if (job === 'mark_read') {
    return handleMarkRead(params);
  }

  return jsonOk({ msg: 'Learning Curve Sheets v7 — Use POST for data operations.' });
}

// ─────────────────────────────────────────────────────────────────────────────
// CORE HANDLER
// ─────────────────────────────────────────────────────────────────────────────

function handleRequest(e) {
  var lock = LockService.getScriptLock();
  try {
    lock.waitLock(30000);
  } catch (lockErr) {
    return jsonErr('Lock timeout — another sync is running. Retry in 30s.');
  }

  try {
    var payload = parsePayload(e);
    var action    = String(payload.action || 'sync').trim().toLowerCase();
    var job       = String(payload.job    || '').trim().toLowerCase();
    var sheetName = String(payload.sheet  || '').trim();

    if (action === 'ping') {
      return jsonOk({ msg: 'Learning Curve Sheets v7 OK', ts: new Date().toISOString() });
    }

    // ── GMAIL INBOX JOBS ──────────────────────────────────────────────────
    if (job === 'read_inbox') {
      lock.releaseLock();
      return handleReadInbox(payload);
    }
    if (job === 'mark_read') {
      lock.releaseLock();
      return handleMarkRead(payload);
    }
    if (job === 'reply_mail') {
      lock.releaseLock();
      return handleReplyMail(payload);
    }

    // ── SEND MAIL via GmailApp ───────────────────────────────────────────
    if (action === 'send_mail') {
      lock.releaseLock();
      return handleSendMail(payload);
    }

    if (!sheetName) {
      return jsonErr('Missing required field: sheet');
    }

    var ss    = SpreadsheetApp.getActiveSpreadsheet();
    var sheet = getOrCreate(ss, sheetName);

    // ── CLEAR + BULK LOAD ─────────────────────────────────────────────────
    if (action === 'clear_and_load') {
      var rows = parseRows(payload.rows);
      sheet.clearContents();

      if (rows.length === 0) {
        return jsonOk({ sheet: sheetName, rows: 0, action: 'cleared' });
      }

      var headers = Object.keys(rows[0]);
      var matrix  = [headers];

      for (var i = 0; i < rows.length; i++) {
        var row = [];
        for (var j = 0; j < headers.length; j++) {
          row.push(cellValue(rows[i][headers[j]]));
        }
        matrix.push(row);
      }

      sheet.getRange(1, 1, matrix.length, headers.length).setValues(matrix);
      styleHeader(sheet, headers.length);
      autoResizeCols(sheet, headers.length);

      return jsonOk({ sheet: sheetName, rows: rows.length, action: 'clear_and_load' });
    }

    // ── DELETE ROW BY ID ──────────────────────────────────────────────────
    if (action === 'delete') {
      var delId = String(payload.id !== undefined ? payload.id : '').trim();
      if (!delId) return jsonErr('Missing id for delete');

      var data = sheet.getDataRange().getValues();
      var deleted = 0;
      for (var r = data.length - 1; r >= 1; r--) {
        if (String(data[r][0]).trim() === delId) {
          sheet.deleteRow(r + 1);
          deleted++;
        }
      }
      return jsonOk({ sheet: sheetName, deleted: deleted, id: delId });
    }

    // ── UPSERT SINGLE ROW (action=sync, default) ──────────────────────────
    var clean = {};
    for (var k in payload) {
      if (k !== 'sheet' && k !== 'action') {
        clean[k] = payload[k];
      }
    }
    var keys = Object.keys(clean);
    if (keys.length === 0) {
      return jsonErr('No data fields provided for sync');
    }

    // Ensure header row
    if (sheet.getLastRow() === 0) {
      sheet.appendRow(keys);
      styleHeader(sheet, keys.length);
      autoResizeCols(sheet, keys.length);
    }

    var sheetData = sheet.getDataRange().getValues();
    var hdrs      = sheetData[0].map(String);

    // Add any new columns dynamically
    for (var ci = 0; ci < keys.length; ci++) {
      if (hdrs.indexOf(keys[ci]) === -1) {
        hdrs.push(keys[ci]);
        var newCol = hdrs.length;
        sheet.getRange(1, newCol).setValue(keys[ci]);
        styleHeader(sheet, newCol);
      }
    }

    var rowVals  = hdrs.map(function(h) { return clean[h] !== undefined ? cellValue(clean[h]) : ''; });
    var targetId = String(clean.id !== undefined ? clean.id : '').trim();
    var foundRow = -1;

    if (targetId) {
      for (var idx = 1; idx < sheetData.length; idx++) {
        if (String(sheetData[idx][0]).trim() === targetId) {
          foundRow = idx + 1;
          break;
        }
      }
    }

    if (foundRow > 0) {
      sheet.getRange(foundRow, 1, 1, hdrs.length).setValues([rowVals]);
      return jsonOk({ sheet: sheetName, action: 'updated', id: targetId });
    } else {
      sheet.appendRow(rowVals);
      return jsonOk({ sheet: sheetName, action: 'inserted', id: targetId });
    }

  } catch (err) {
    return jsonErr(err.message + (err.stack ? ' | ' + err.stack.substring(0, 300) : ''));
  } finally {
    lock.releaseLock();
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function parsePayload(e) {
  if (!e) return {};
  if (e.postData) {
    if (e.postData.type === 'application/json') {
      try { return JSON.parse(e.postData.contents || '{}'); } catch(je) { return {}; }
    }
    // form-encoded
    return e.parameter || {};
  }
  return e.parameter || {};
}

function parseRows(raw) {
  if (!raw) return [];
  if (typeof raw === 'string') {
    try { var r = JSON.parse(raw); return Array.isArray(r) ? r : []; } catch(e) { return []; }
  }
  return Array.isArray(raw) ? raw : [];
}

/** Sanitise a cell value — no undefined/null/object weirdness */
function cellValue(v) {
  if (v === null || v === undefined) return '';
  if (typeof v === 'boolean')        return v ? 'Yes' : 'No';
  if (typeof v === 'object')         return JSON.stringify(v).substring(0, 500);
  var s = String(v).trim();
  // Prevent formula injection
  if (s.length > 0 && (s[0] === '=' || s[0] === '+' || s[0] === '-' || s[0] === '@')) {
    return "'" + s;
  }
  return s;
}

function getOrCreate(ss, name) {
  var sh = ss.getSheetByName(name);
  if (!sh) sh = ss.insertSheet(name);
  return sh;
}

function styleHeader(sheet, colCount) {
  if (colCount < 1) return;
  try {
    var hRange = sheet.getRange(1, 1, 1, colCount);
    hRange.setFontWeight('bold')
          .setBackground('#1a3a28')
          .setFontColor('#ffffff')
          .setWrap(false)
          .setFontSize(10);
  } catch(e) {}
}

function autoResizeCols(sheet, colCount) {
  try {
    for (var i = 1; i <= colCount; i++) {
      sheet.autoResizeColumn(i);
    }
  } catch(e) {}
}

function jsonOk(obj) {
  obj.ok = true;
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function jsonErr(msg) {
  return ContentService
    .createTextOutput(JSON.stringify({ ok: false, error: msg }))
    .setMimeType(ContentService.MimeType.JSON);
}

// ─────────────────────────────────────────────────────────────────────────────
// GMAIL INBOX — Read, Mark Read, Reply
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Read inbox threads via GmailApp.search()
 * Params: query (string), max (number, default 30)
 */
function handleReadInbox(params) {
  try {
    var query = String(params.query || 'in:inbox').trim();
    var max   = parseInt(params.max || '30', 10);
    if (isNaN(max) || max < 1) max = 30;
    if (max > 100) max = 100;

    var threads = GmailApp.search(query, 0, max);
    var mails   = [];

    for (var i = 0; i < threads.length; i++) {
      var thread   = threads[i];
      var messages = thread.getMessages();
      var last     = messages[messages.length - 1];

      // Parse "Name <email>" or plain email
      var fromRaw   = last.getFrom();
      var fromName  = fromRaw;
      var fromEmail = fromRaw;
      var matchName = fromRaw.match(/^(.*?)\s*<([^>]+)>/);
      if (matchName) {
        fromName  = matchName[1].replace(/^"|"$/g, '').trim() || matchName[2];
        fromEmail = matchName[2].trim();
      }

      mails.push({
        thread_id     : thread.getId(),
        subject       : thread.getFirstMessageSubject(),
        from_name     : fromName,
        from_email    : fromEmail,
        snippet       : thread.getLastMessageDate() ? last.getPlainBody().substring(0, 160).replace(/\s+/g, ' ').trim() : '',
        date          : last.getDate().toISOString(),
        is_unread     : thread.isUnread(),
        is_starred    : thread.isImportant(),
        message_count : messages.length,
        labels        : thread.getLabels().map(function(l) { return l.getName(); })
      });
    }

    return jsonOk({ success: true, mails: mails, count: mails.length });

  } catch (err) {
    return jsonOk({ success: false, error: 'read_inbox failed: ' + err.message });
  }
}

/**
 * Mark a thread as read.
 * Params: thread_id (string)
 */
function handleMarkRead(params) {
  try {
    var threadId = String(params.thread_id || '').trim();
    if (!threadId) return jsonOk({ success: false, error: 'Missing thread_id' });

    var thread = GmailApp.getThreadById(threadId);
    if (!thread) return jsonOk({ success: false, error: 'Thread not found: ' + threadId });

    thread.markRead();
    return jsonOk({ success: true, thread_id: threadId });

  } catch (err) {
    return jsonOk({ success: false, error: 'mark_read failed: ' + err.message });
  }
}

/**
 * Reply to a thread.
 * Params: thread_id (string), html (string), from_name (string)
 */
function handleReplyMail(params) {
  try {
    var threadId = String(params.thread_id || '').trim();
    var html     = String(params.html      || '').trim();

    if (!threadId) return jsonOk({ success: false, error: 'Missing thread_id' });
    if (!html)     return jsonOk({ success: false, error: 'Missing html' });

    var thread = GmailApp.getThreadById(threadId);
    if (!thread) return jsonOk({ success: false, error: 'Thread not found: ' + threadId });

    var messages = thread.getMessages();
    var last     = messages[messages.length - 1];

    last.replyAll(
      'Please view this email in an HTML-compatible email client.',
      { htmlBody: html, name: String(params.from_name || 'Learning Curve') }
    );

    return jsonOk({ success: true, thread_id: threadId });

  } catch (err) {
    return jsonOk({ success: false, error: 'reply_mail failed: ' + err.message });
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// MAIL SENDER via GmailApp
// ─────────────────────────────────────────────────────────────────────────────

function handleSendMail(payload) {
  try {
    var to       = String(payload.to      || '').trim();
    var subject  = String(payload.subject || 'Learning Curve').trim();
    var html     = String(payload.html    || '').trim();
    var fromName = String(payload.from_name || 'Learning Curve').trim();

    if (!to)   return jsonErr('Missing: to');
    if (!html) return jsonErr('Missing: html');

    // Basic email validation
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(to)) {
      return jsonErr('Invalid email: ' + to);
    }

    GmailApp.sendEmail(to, subject, 'Please view this email in an HTML-compatible email client.', {
      htmlBody: html,
      name: fromName,
      noReply: true
    });

    return jsonOk({ sent: true, to: to, subject: subject });

  } catch (err) {
    return jsonErr('Mail send failed: ' + err.message);
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// SHEET REGISTRY — defines expected headers for each sheet
// Used by setupAllSheets() to pre-create sheets with correct headers
// ─────────────────────────────────────────────────────────────────────────────

var SHEET_HEADERS = {
  // USER SIDE
  'U - Users':            ['id','name','email','role','status','registered_at'],
  'U - Enrollments':      ['id','user_id','user_name','course_id','course_title','progress','enrolled_at'],
  'U - Task Submissions': ['id','user','task','course','status','grade','points','submitted_at'],
  'U - Support Tickets':  ['id','user','subject','category','priority','status','created_at'],
  'U - Ticket Replies':   ['id','ticket_id','user','is_admin','message','created_at'],
  'U - Chat Messages':    ['id','user','session','message','is_admin','is_read','status','created_at'],
  'U - Certificates':     ['id','user_id','user_name','course_id','course_title','progress','completed_at'],
  'U - Data Exports':     ['id','user','type','action','status','file_size','created_at'],
  'U - Notes':            ['id','user','topic','note_preview','created_at'],
  'U - Bookmarks':        ['id','user','topic','created_at'],
  'U - Student Feedbacks':['id','student_type','category','rating','subject','message','status','created_at'],
  'U - Course Feedbacks': ['id','user','course','emoji_rating','comment','created_at'],

  // ADMIN SIDE
  'A - Courses':           ['id','title','category','level','instructor','published','price','duration','created_at'],
  'A - Tasks':             ['id','title','course','points','due_date','assigned_to','created_at'],
  'A - Announcements':     ['id','title','body','active','created_at'],
  'A - Ads':               ['id','title','powered_by','type','total_amount','advance_paid','due_amount','active','deadline','created_at'],
  'A - Staff':             ['id','name','email','position','salary','currency','cycle','joining_date','status','created_at'],
  'A - Staff Work Logs':   ['id','staff','date','clock_in','clock_out','hours','status'],
  'A - Salary Payments':   ['id','staff','amount','currency','period','hours','status','paid_at'],
  'A - Finance Accounts':  ['id','name','type','balance','currency','created_at'],
  'A - Finance Transactions':['id','code','type','flow','sender','receiver','amount','status','notes','created_at'],
  'A - Activity Logs':     ['id','user','action','model','model_id','detail','ip','created_at'],
  'A - Mail Logs':         ['id','mail_type','recipient','recipient_name','user_id','success','sent_at','error'],
  'A - Site Settings':     ['id','key','value','updated_at'],
  'A - Scheduled Payments':['id','name','recipient','amount','day','time_ist','is_active','last_run_at'],
  'A - Team Collaborations':['id','title','department','priority','status','due_date','created_at'],
  'A - Technical Reports': ['id','title','status','priority','created_at'],

  // CAMPUS SIDE
  'C - Campus Students':     ['id','name','email','college','student_id','department','semester','status','email_verified','registered_at','approved_at'],
  'C - Campus Enrollments':  ['id','student','email','course','progress','completed_at','enrolled_at'],
  'C - Campus Domains':      ['id','domain','college_name','is_active','created_at'],
  'C - Institute Admins':    ['id','college_name','email','contact_person','phone','domain','status','website','registered_at'],
  'C - College Departments': ['id','college','name','code','head_name','is_active','created_at'],
  'C - College Exams':       ['id','college','title','subject','exam_date','start_time','duration','total_marks','status','published_at'],
  'C - Exam Results':        ['id','exam','student','email','score','status','submitted_at'],
  'C - Exam Questions':      ['id','exam_id','type','question','option_a','option_b','option_c','option_d','correct_answer','marks','order'],
  'C - Exam Answers':        ['id','attempt_id','question_id','selected_option','answer_text','is_correct','marks_awarded'],
  'C - Result Inquiries':    ['id','exam','student','subject','status','response','created_at']
};

// ─────────────────────────────────────────────────────────────────────────────
// MANUAL TRIGGER: Run from Apps Script Editor to pre-create all sheets
// ─────────────────────────────────────────────────────────────────────────────

function setupAllSheets() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var created = 0;
  var skipped = 0;

  for (var name in SHEET_HEADERS) {
    var headers = SHEET_HEADERS[name];
    var sh = ss.getSheetByName(name);

    if (!sh) {
      sh = ss.insertSheet(name);
      sh.appendRow(headers);
      styleHeader(sh, headers.length);
      autoResizeCols(sh, headers.length);
      created++;
    } else {
      // Sheet exists — ensure headers are correct
      if (sh.getLastRow() === 0) {
        sh.appendRow(headers);
        styleHeader(sh, headers.length);
        autoResizeCols(sh, headers.length);
      } else {
        // Add any missing columns
        var existing = sh.getRange(1, 1, 1, sh.getLastColumn()).getValues()[0].map(String);
        for (var i = 0; i < headers.length; i++) {
          if (existing.indexOf(headers[i]) === -1) {
            sh.getRange(1, existing.length + 1).setValue(headers[i]);
            styleHeader(sh, existing.length + 1);
            existing.push(headers[i]);
          }
        }
      }
      skipped++;
    }
  }

  SpreadsheetApp.getUi().alert(
    'Setup complete!\nCreated: ' + created + ' sheets\nUpdated: ' + skipped + ' existing sheets'
  );
}

// ─────────────────────────────────────────────────────────────────────────────
// MANUAL TRIGGER: Test ping
// ─────────────────────────────────────────────────────────────────────────────

function testScript() {
  // Run this once from the editor to grant Gmail permission
  var threads = GmailApp.search('in:inbox', 0, 1);
  Logger.log('testScript: found ' + threads.length + ' thread(s) — Gmail permission granted.');
}

function testPing() {
  var url = ScriptApp.getService().getUrl();
  if (!url) { Logger.log('No deployment URL found. Deploy as web app first.'); return; }
  var r = UrlFetchApp.fetch(url + '?action=ping');
  Logger.log('Ping response: ' + r.getContentText());
}

// ─────────────────────────────────────────────────────────────────────────────
// MANUAL TRIGGER: Clear all data (keep headers) — USE WITH CAUTION
// ─────────────────────────────────────────────────────────────────────────────

function clearAllData() {
  var ui = SpreadsheetApp.getUi();
  var resp = ui.alert('⚠️ Clear ALL sheet data?', 'This will delete all rows (keeping headers) in every sheet. Cannot be undone.', ui.ButtonSet.YES_NO);
  if (resp !== ui.Button.YES) { ui.alert('Cancelled.'); return; }

  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var sheets = ss.getSheets();
  var cleared = 0;

  for (var i = 0; i < sheets.length; i++) {
    var sh = sheets[i];
    var lastRow = sh.getLastRow();
    if (lastRow > 1) {
      sh.deleteRows(2, lastRow - 1);
      cleared++;
    }
  }
  ui.alert('Cleared ' + cleared + ' sheets (data rows removed, headers kept).');
}
