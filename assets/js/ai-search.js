jQuery(document).ready(function($) {
  const input = $('#teesney-ai-search-input');
  const voiceBtn = $('#teesney-ai-voice-btn');
  const status = $('#teesney-ai-status');
  const resultBox = $('<div id="teesney-ai-results" style="margin-top:25px;text-align:center;"></div>').insertAfter('.teesney-ai-search');

  function renderResults(data) {
    resultBox.empty();
    if (!data.results || data.results.length === 0) {
      resultBox.html('<p style="color:#777;">No designs found. Try a different phrase.</p>');
      return;
    }

    const grid = $('<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:center;"></div>');
    data.results.forEach(item => {
      const card = $(`
        <div style="width:180px;border:1px solid #e7e7e7;padding:10px;background:#fff;border-radius:8px;">
          <a href="${item.link}">
            <img src="${item.image || ''}" style="width:100%;height:140px;object-fit:cover;border-radius:6px;">
          </a>
          <div style="margin-top:8px;font-size:14px;">${item.title}</div>
        </div>
      `);
      grid.append(card);
    });
    resultBox.append(grid);
  }

  function runAISearch(query) {
    if (!query.trim()) {
      $('#teesney-ai-results').empty();
      return;
    }
    status.text('Searching...');
    $.post(TeesneyAI.ajax_url, {
      action: 'teesney_ai_search',
      query: query,
      nonce: TeesneyAI.nonce
    }, function(res) {
      status.text('');
      if (res.success) renderResults(res.data);
      else resultBox.html('<p style="color:red;">Error performing search.</p>');
    });
  }

  input.on('keyup', function(e) {
    if (e.keyCode === 13) runAISearch($(this).val());
  });

  // Voice recognition
  if ('webkitSpeechRecognition' in window) {
    const recognition = new webkitSpeechRecognition();
    recognition.continuous = false;
    recognition.interimResults = false;
    recognition.lang = 'en-US';

    voiceBtn.on('click', function() {
      recognition.start();
      status.text('Listening... 🎙️');
    });

    recognition.onresult = function(event) {
      const transcript = event.results[0][0].transcript;
      input.val(transcript);
      status.text('You said: "' + transcript + '"');
      runAISearch(transcript);
    };

    recognition.onerror = err => status.text('Voice recognition error: ' + err.error);
    recognition.onend = () => status.text('');
  } else {
    voiceBtn.prop('disabled', true);
    status.text('Voice search not supported on this browser.');
  }
});
