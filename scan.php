<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Scan QR';
$currentPage = 'scan';
$defaultEntrance = setting('default_entrance', 'Main Entrance');
$apiUrl = APP_BASE . '/api/scan.php';

$extraHead = '<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>';
$extraScripts = '<script>
(function () {
  const resultBox = document.getElementById("scan-result");
  const entranceInput = document.getElementById("entrance");
  const manualForm = document.getElementById("manual-scan");
  const apiUrl = ' . json_encode($apiUrl) . ';
  const COOLDOWN_MS = 2000;
  let busy = false;
  let lastCode = "";
  let cooldownTimer = null;

  function appendCooldownNote(secondsLeft) {
    let note = document.getElementById("scan-cooldown");
    if (!note) {
      note = document.createElement("p");
      note.id = "scan-cooldown";
      note.className = "muted";
      resultBox.appendChild(note);
    }
    if (secondsLeft > 0) {
      note.textContent = "Ready for next scan in " + secondsLeft + "s…";
    } else {
      note.textContent = "Ready for next scan.";
    }
  }

  function startCooldown() {
    let remaining = Math.ceil(COOLDOWN_MS / 1000);
    appendCooldownNote(remaining);
    if (cooldownTimer) clearInterval(cooldownTimer);
    cooldownTimer = setInterval(function () {
      remaining -= 1;
      if (remaining <= 0) {
        clearInterval(cooldownTimer);
        cooldownTimer = null;
        busy = false;
        appendCooldownNote(0);
      } else {
        appendCooldownNote(remaining);
      }
    }, 1000);
  }

  async function processQr(code, fromManual) {
    code = (code || "").trim();
    if (!code || busy) return;
    // Camera keeps reading the same QR — wait for a different code after cooldown.
    if (!fromManual && code === lastCode) return;

    busy = true;
    lastCode = code;
    resultBox.innerHTML = \'<div class="alert alert-info">Processing…</div>\';

    try {
      const response = await fetch(apiUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({
          qr_code: code,
          entrance: entranceInput.value || "Main Entrance"
        })
      });
      const raw = await response.text();
      let data;
      try {
        data = JSON.parse(raw);
      } catch (parseErr) {
        throw new Error("Invalid server response");
      }
      const tone = data.ok ? "success" : "error";
      let html = \'<div class="alert alert-\' + tone + \'">\' + (data.message || "Done") + "</div>";
      if (data.visitor) {
        html += \'<div class="stack"><strong>\' + data.visitor.name + "</strong>"
          + \'<span class="muted">Company: \' + (data.visitor.company || "—") + "</span>"
          + \'<span class="muted">Host: \' + (data.visitor.host || "—") + "</span></div>";
      }
      if (data.reason) {
        html += \'<p class="muted">Reason: \' + data.reason + "</p>";
      }
      resultBox.innerHTML = html;
    } catch (err) {
      resultBox.innerHTML = \'<div class="alert alert-error">Scanner request failed. Please refresh and try again.</div>\';
    } finally {
      startCooldown();
      if (fromManual) {
        document.getElementById("manual-code").value = "";
      }
    }
  }

  manualForm.addEventListener("submit", function (event) {
    event.preventDefault();
    const code = document.getElementById("manual-code").value.trim();
    lastCode = "";
    processQr(code, true);
  });

  const scanner = new Html5Qrcode("reader");
  Html5Qrcode.getCameras().then(function (devices) {
    if (!devices || !devices.length) {
      resultBox.innerHTML = \'<div class="alert alert-info">No camera found. Use manual QR entry below.</div>\';
      return;
    }
    const cameraId = devices[0].id;
    let missCount = 0;
    scanner.start(
      cameraId,
      { fps: 8, qrbox: { width: 240, height: 240 } },
      function (decodedText) {
        missCount = 0;
        processQr(decodedText, false);
      },
      function () {
        // QR left the frame — allow the same code to be scanned again later.
        missCount += 1;
        if (!busy && missCount > 8) {
          lastCode = "";
          missCount = 0;
        }
      }
    ).catch(function () {
      resultBox.innerHTML = \'<div class="alert alert-info">Camera permission denied. Use manual QR entry.</div>\';
    });
  }).catch(function () {
    resultBox.innerHTML = \'<div class="alert alert-info">Camera unavailable. Use manual QR entry.</div>\';
  });
})();
</script>';

require __DIR__ . '/includes/header.php';
?>

<section class="scan-stage">
  <div class="panel">
    <div class="panel-head">
      <h2>Camera scanner</h2>
    </div>
    <label style="margin-bottom:0.85rem">
      Entrance
      <input type="text" id="entrance" value="<?= e($defaultEntrance) ?>">
    </label>
    <div id="reader"></div>
  </div>

  <div class="stack">
    <div class="panel">
      <div class="panel-head"><h2>Manual entry</h2></div>
      <form id="manual-scan" class="manual-box">
        <label>
          Visitor QR code
          <input type="text" id="manual-code" placeholder="Paste or type QR code" required>
        </label>
        <button class="btn" type="submit">Process code</button>
      </form>
    </div>
    <div class="panel">
      <div class="panel-head"><h2>Result</h2></div>
      <div id="scan-result" class="result-box">
        <p class="muted">Scan a visitor QR to check in or check out automatically.</p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
