<?php
/** @var array $invoice */
/** @var array $user */
$title = 'Pay via M-Pesa';
ob_start();
?>
<div class="max-w-lg mx-auto mt-8 bg-white rounded-2xl shadow-md p-8">
    <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
            <svg class="w-6 h-6 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Pay School Fee via M-Pesa</h1>
            <p class="text-sm text-gray-500">Invoice <?= htmlspecialchars($invoice['invoice_number']) ?></p>
        </div>
    </div>

    <!-- Invoice summary -->
    <div class="bg-gray-50 rounded-xl p-4 mb-6 text-sm space-y-1">
        <div class="flex justify-between">
            <span class="text-gray-500">Student</span>
            <span class="font-medium"><?= htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']) ?></span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Admission No.</span>
            <span><?= htmlspecialchars($invoice['admission_number']) ?></span>
        </div>
        <div class="flex justify-between">
            <span class="text-gray-500">Balance Due</span>
            <span class="font-bold text-green-700 text-base">KES <?= number_format((float)$invoice['balance'], 2) ?></span>
        </div>
    </div>

    <!-- STK Push form -->
    <div id="pay-form">
        <label class="block text-sm font-medium text-gray-700 mb-1">M-Pesa Phone Number</label>
        <input id="mpesa-phone" type="tel" placeholder="07XXXXXXXX"
               class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none mb-4"
               maxlength="13">
        <p class="text-xs text-gray-400 mb-4">Enter the Safaricom number to receive the STK push prompt.</p>
        <button id="pay-btn" onclick="initiatePay()"
                class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-2.5 rounded-lg transition">
            Pay KES <?= number_format((float)$invoice['balance'], 2) ?>
        </button>
    </div>

    <!-- Status panel (hidden until push sent) -->
    <div id="status-panel" class="hidden mt-6 text-center">
        <div id="status-spinner" class="flex flex-col items-center gap-3">
            <svg class="animate-spin w-10 h-10 text-green-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
            <p class="text-sm text-gray-600">Waiting for M-Pesa confirmation on your phone…</p>
            <p class="text-xs text-gray-400">Enter your M-Pesa PIN when prompted. This may take up to 60 seconds.</p>
        </div>
        <div id="status-success" class="hidden">
            <svg class="w-14 h-14 text-green-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <p class="text-green-700 font-semibold text-lg">Payment Received!</p>
            <p id="receipt-text" class="text-sm text-gray-500 mt-1"></p>
            <a href="/finance/invoices/<?= (int)$invoice['id'] ?>"
               class="mt-4 inline-block bg-green-700 text-white px-6 py-2 rounded-lg text-sm font-medium">
                View Invoice
            </a>
        </div>
        <div id="status-failed" class="hidden">
            <svg class="w-14 h-14 text-red-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <p class="text-red-600 font-semibold">Payment Failed</p>
            <p id="fail-text" class="text-sm text-gray-500 mt-1"></p>
            <button onclick="resetForm()" class="mt-4 text-sm text-green-700 underline">Try again</button>
        </div>
    </div>

    <p class="text-xs text-gray-400 text-center mt-6">
        Secured by Safaricom M-Pesa Daraja API. Your PIN is never shared with this system.
    </p>
</div>

<script>
let pollTimer = null;

async function initiatePay() {
    const phone = document.getElementById('mpesa-phone').value.trim();
    if (!phone) { alert('Enter your M-Pesa phone number.'); return; }

    document.getElementById('pay-btn').disabled = true;
    document.getElementById('pay-btn').textContent = 'Sending…';

    try {
        const res = await fetch('/mpesa/initiate', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                invoice_id: '<?= (int)$invoice['id'] ?>',
                phone,
                csrf_token: document.querySelector('meta[name="csrf-token"]')?.content ?? ''
            })
        });
        const data = await res.json();
        if (!data.success) {
            alert(data.message ?? 'Failed to send STK push.');
            resetForm();
            return;
        }
        document.getElementById('pay-form').classList.add('hidden');
        document.getElementById('status-panel').classList.remove('hidden');
        pollStatus(data.checkout_id, 0);
    } catch (e) {
        alert('Network error. Please try again.');
        resetForm();
    }
}

function pollStatus(checkoutId, attempts) {
    if (attempts >= 24) { // ~2 min
        showFailed('No response from M-Pesa. If you entered your PIN, please wait a moment and check your invoice.');
        return;
    }
    pollTimer = setTimeout(async () => {
        try {
            const res  = await fetch('/mpesa/status?checkout_id=' + encodeURIComponent(checkoutId));
            const data = await res.json();
            if (data.status === 'Completed') {
                showSuccess('Receipt: ' + (data.receipt ?? '') + ' · KES ' + ((data.amount_cents ?? 0) / 100).toFixed(2));
            } else if (data.status === 'Failed' || data.status === 'RecordingFailed') {
                showFailed(data.message ?? 'Payment was not completed.');
            } else {
                pollStatus(checkoutId, attempts + 1);
            }
        } catch { pollStatus(checkoutId, attempts + 1); }
    }, 5000);
}

function showSuccess(msg) {
    document.getElementById('status-spinner').classList.add('hidden');
    document.getElementById('status-success').classList.remove('hidden');
    document.getElementById('receipt-text').textContent = msg;
}

function showFailed(msg) {
    document.getElementById('status-spinner').classList.add('hidden');
    document.getElementById('status-failed').classList.remove('hidden');
    document.getElementById('fail-text').textContent = msg;
}

function resetForm() {
    clearTimeout(pollTimer);
    document.getElementById('pay-form').classList.remove('hidden');
    document.getElementById('status-panel').classList.add('hidden');
    document.getElementById('status-spinner').classList.remove('hidden');
    document.getElementById('status-success').classList.add('hidden');
    document.getElementById('status-failed').classList.add('hidden');
    document.getElementById('pay-btn').disabled = false;
    document.getElementById('pay-btn').textContent = 'Pay KES <?= number_format((float)$invoice['balance'], 2) ?>';
}
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout/app.php';
