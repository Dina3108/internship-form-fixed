function doPost(e) {
  try {
    var ss = SpreadsheetApp.openById('16y-MowJvyDlvyCQdce55tte7IdJXFa6jTkG3mLT04BY');
    var sheet = ss.getSheetByName('Sheet1') || ss.getSheets()[0];

    if (sheet.getLastRow() === 0) {
      sheet.appendRow([
        'ID', 'Submitted At', 'Full Name', 'Email', 'Phone / WhatsApp',
        'College & Degree', 'Internship Track', 'Preferred Duration',
        'Portfolio / Resume Link', 'Skills & Brief Intro'
      ]);
    }

    var raw = e.postData && e.postData.contents ? e.postData.contents : '{}';
    var data = JSON.parse(raw);

    var id = Utilities.getUuid().slice(0, 8);
    var submittedAt = new Date().toISOString();

    sheet.appendRow([
      id,
      submittedAt,
      data.fullName || '',
      data.email || '',
      data.phone || '',
      data.college || '',
      data.track || '',
      data.duration || '',
      data.portfolioLink || '',
      data.intro || ''
    ]);

    return ContentService
      .createTextOutput(JSON.stringify({ ok: true, id: id, message: 'Application submitted and saved to Google Sheet!' }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ ok: false, error: err.message }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}
