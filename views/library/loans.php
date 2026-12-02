<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$pageTitle = 'Borrow & Return';
$pageDescription = 'Issue books to members, record returns, and find active loans quickly.';
require BASE_PATH . '/views/library/_header.php';
$overdueCount = count(array_filter($openLoans, static fn(array $loan): bool => (int)$loan['overdue_days'] > 0));
?>
<style>
.loan-shortcuts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.7rem;margin-bottom:1rem}.loan-shortcut{display:flex;align-items:center;gap:.75rem;min-height:76px;padding:.85rem 1rem;border:1px solid #dce9e0;border-radius:12px;background:linear-gradient(135deg,#fff,#f4faf6);color:#214634;text-decoration:none;transition:transform .15s,border-color .15s}.loan-shortcut:hover{transform:translateY(-2px);border-color:#8dc5a1}.loan-shortcut-icon{display:grid;place-items:center;width:40px;height:40px;flex:0 0 40px;border-radius:11px;background:#e6f4eb;color:#087a48;font-size:1.2rem;font-weight:800}.loan-shortcut strong{display:block;font-size:.82rem}.loan-shortcut small{display:block;margin-top:.2rem;color:#718078;font-size:.7rem;line-height:1.3}.loan-summary{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.8rem}.loan-summary span{padding:.4rem .65rem;border:1px solid #e0eae3;border-radius:999px;background:#f8fbf9;color:#4c6255;font-size:.72rem;font-weight:700}.loan-summary .overdue{background:#fff1ee;border-color:#f2d6d0;color:#a33d2d}.loan-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem;align-items:end}.loan-field{display:grid;gap:.35rem;color:#506259;font-size:.75rem;font-weight:750}.loan-field input,.loan-field select{width:100%;min-height:43px;padding:.62rem .7rem;border:1px solid #d5e1d9;border-radius:8px;background:#fff;color:#243b30;font:inherit;font-weight:450}.loan-field .loan-search{min-height:43px;padding:.62rem .7rem;font-size:.82rem}.loan-field small{color:#7b8981;font-size:.68rem;font-weight:450}.loan-form-actions{grid-column:1/-1;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}.loan-form-actions .library-button{min-height:44px;padding:.7rem 1rem}.loan-search-bar{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}.loan-search-bar input{width:min(100%,360px);min-height:40px;padding:.55rem .7rem;border:1px solid #d5e1d9;border-radius:8px;font:inherit;font-size:.8rem}.loan-search-count{color:#708078;font-size:.72rem}.loan-empty-filter{display:none;padding:1rem;text-align:center;color:#708078;font-size:.8rem}.loan-combobox{position:relative}.loan-combobox-input{padding-right:2.3rem!important}.loan-combobox-input:focus{outline:3px solid rgba(8,122,72,.14);border-color:#58a778}.loan-combobox-list{position:absolute;z-index:50;top:calc(100% + 4px);left:0;right:0;max-height:260px;overflow:auto;padding:.3rem;border:1px solid #d5e1d9;border-radius:9px;background:#fff;box-shadow:0 10px 28px rgba(26,58,39,.16)}.loan-combobox-option{display:block;width:100%;padding:.62rem .65rem;border:0;border-radius:6px;background:#fff;color:#294536;text-align:left;font:inherit;font-size:.76rem;cursor:pointer}.loan-combobox-option:hover,.loan-combobox-option:focus{outline:0;background:#edf7f0;color:#087a48}.loan-combobox-empty{padding:.7rem;color:#748078;font-size:.74rem;font-weight:500}.loan-source{display:none!important}@media(max-width:700px){.loan-shortcuts{grid-template-columns:1fr}.loan-shortcut{min-height:66px}.loan-form{grid-template-columns:1fr}.loan-form-actions{grid-column:auto}.loan-search-bar{width:100%}.loan-search-bar input{width:100%}}
</style>

<section class="loan-shortcuts" aria-label="Quick library actions">
    <a class="loan-shortcut" href="/library/books#add-book-title"><span class="loan-shortcut-icon" aria-hidden="true">＋</span><span><strong>Add a book title</strong><small>Register a new book in the catalogue</small></span></a>
    <a class="loan-shortcut" href="/library/inventory#add-copies-title"><span class="loan-shortcut-icon" aria-hidden="true">▤</span><span><strong>Add book copies</strong><small>Add stock and accession numbers</small></span></a>
    <a class="loan-shortcut" href="/library/members"><span class="loan-shortcut-icon" aria-hidden="true">♙</span><span><strong>Register a borrower</strong><small>Add students, teachers, or staff</small></span></a>
</section>

<div class="loan-summary" aria-label="Current loan totals"><span><?= number_format(count($openLoans)) ?> books currently borrowed</span><span class="overdue"><?= number_format($overdueCount) ?> overdue</span><span><?= number_format(count($copies)) ?> copies available to issue</span></div>

<section class="library-card" aria-labelledby="checkout-title">
    <div class="library-card-head"><div><h2 id="checkout-title">Issue a book</h2><p>Choose a borrower and available copy. Student loans need a due date; staff defaults to one year.</p></div></div>
    <div class="library-card-body">
        <form method="POST" action="/library/loans" class="loan-form" id="library-checkout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label class="loan-field">Find a borrower
                <div class="loan-combobox" data-loan-combobox="checkout-member"><input class="loan-search loan-combobox-input" type="search" data-combobox-input="checkout-member" placeholder="Type a name, type, or admission number" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="checkout-member-list" required><input type="hidden" name="member_id" id="checkout-member"><div class="loan-combobox-list" id="checkout-member-list" role="listbox" hidden></div><select class="loan-source" id="checkout-member-options" aria-hidden="true" tabindex="-1"><option value="" data-type="">Select a borrower</option><?php foreach ($members as $member): ?><option value="<?= (int)$member['id'] ?>" data-type="<?= htmlspecialchars($member['member_type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($member['member_name'] . ' (' . $member['member_type'] . ' · ' . $member['member_reference'] . ')', ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?><?php foreach ($memberCandidates as $candidate): ?><option value="new:<?= htmlspecialchars($candidate['candidate_type'], ENT_QUOTES, 'UTF-8') ?>:<?= (int)$candidate['candidate_id'] ?>" data-type="<?= htmlspecialchars($candidate['candidate_type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($candidate['candidate_name'] . ' (' . $candidate['candidate_type'] . ' · ' . $candidate['candidate_reference'] . ' · register on issue)', ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                <small><?= count($members) ?> registered · <?= count($memberCandidates) ?> active school member(s) can be registered when issuing</small>
            </label>
            <label class="loan-field">Find an available book copy
                <div class="loan-combobox" data-loan-combobox="checkout-copy" data-empty-message="No available copies. Add stock first."><input class="loan-search loan-combobox-input" type="search" data-combobox-input="checkout-copy" placeholder="Type a title, author, or accession number" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="checkout-copy-list" required><input type="hidden" name="copy_id" id="checkout-copy"><div class="loan-combobox-list" id="checkout-copy-list" role="listbox" hidden></div><select class="loan-source" id="checkout-copy-options" aria-hidden="true" tabindex="-1"><option value="">Select an available copy</option><?php foreach ($copies as $copy): ?><option value="<?= (int)$copy['id'] ?>"><?= htmlspecialchars($copy['title'] . ' · ' . $copy['accession_number'] . ' · ' . $copy['author'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                <small><?= count($copies) ?> available copy/copies</small>
            </label>
            <label class="loan-field">Checkout date<input type="date" name="checkout_date" id="checkout-date" value="<?= date('Y-m-d') ?>" required></label>
            <label class="loan-field">Due date<input type="date" name="due_date" id="due-date"><small id="due-date-help">Select a borrower to see the due-date requirement.</small></label>
            <div class="loan-form-actions"><button class="library-button primary" type="submit" <?= (empty($members) && empty($memberCandidates)) || empty($copies) ? 'disabled' : '' ?>>Issue book</button><?php if (empty($members) && empty($memberCandidates)): ?><a class="library-button" href="/library/members">Register a borrower</a><?php endif; ?><?php if (empty($copies)): ?><a class="library-button" href="/library/inventory">Add stock</a><?php endif; ?></div>
        </form>
    </div>
</section>

<section class="library-card" aria-labelledby="active-loans-title">
    <div class="library-card-head"><div><h2 id="active-loans-title">Current loans</h2><p>Record a return when a book comes back to the library.</p></div><div class="library-actions"><a class="library-button" href="/library/overdue">Overdue list</a><a class="library-button" href="/library/reports">Loan history</a></div></div>
    <div class="library-card-body" style="padding-bottom:0"><div class="loan-search-bar"><input type="search" id="open-loan-search" placeholder="Find by book, borrower, accession, or date" autocomplete="off" aria-label="Search current loans"><span class="loan-search-count" id="open-loan-count"><?= count($openLoans) ?> loans</span></div></div>
    <?php $loanRows = $openLoans; $showReturn = true; $emptyMessage = 'There are no books currently checked out.'; require BASE_PATH . '/views/library/_loan_table.php'; ?>
    <div class="loan-empty-filter" id="loan-filter-empty">No current loans match that search.</div>
</section>
<script>
(() => {
    document.querySelectorAll('[data-loan-combobox]').forEach((combobox) => {
        const key = combobox.dataset.loanCombobox;
        const input = combobox.querySelector('[data-combobox-input]');
        const value = document.getElementById(key);
        const source = document.getElementById(`${key}-options`);
        const list = document.getElementById(`${key}-list`);
        if (!input || !value || !source || !list) return;

        const close = () => {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        };
        const choose = (option) => {
            value.value = option.value;
            value.dataset.type = option.dataset.type || '';
            input.value = option.textContent.trim();
            input.setCustomValidity('');
            close();
            value.dispatchEvent(new Event('change', { bubbles: true }));
        };
        const render = () => {
            const query = input.value.trim().toLocaleLowerCase();
            value.value = '';
            value.dataset.type = '';
            input.setCustomValidity('');
            list.replaceChildren();
            const matches = Array.from(source.options).filter((option) => option.value !== ''
                && option.textContent.toLocaleLowerCase().includes(query));
            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'loan-combobox-empty';
                empty.textContent = source.options.length <= 1
                    ? (combobox.dataset.emptyMessage || 'No active borrowers found. Register a borrower first.')
                    : 'No matches. Try another name, type, or number.';
                list.append(empty);
            } else {
                const limit = query === '' ? 12 : 25;
                matches.slice(0, limit).forEach((option) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'loan-combobox-option';
                    button.setAttribute('role', 'option');
                    button.textContent = option.textContent.trim();
                    button.addEventListener('click', () => choose(option));
                    list.append(button);
                });
                if (matches.length > limit) {
                    const more = document.createElement('div');
                    more.className = 'loan-combobox-empty';
                    more.textContent = `Showing ${limit} of ${matches.length}; type more to narrow the list.`;
                    list.append(more);
                }
            }
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };
        input.addEventListener('focus', render);
        input.addEventListener('input', () => {
            render();
            if (key === 'checkout-member') value.dispatchEvent(new Event('change', { bubbles: true }));
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
            if (event.key === 'Enter' && !list.hidden) {
                const first = list.querySelector('.loan-combobox-option');
                if (first) { event.preventDefault(); first.click(); }
            }
            if (event.key === 'ArrowDown' && !list.hidden) {
                event.preventDefault();
                list.querySelector('.loan-combobox-option')?.focus();
            }
        });
        document.addEventListener('click', (event) => {
            if (!combobox.contains(event.target)) close();
        });
    });

    const member = document.getElementById('checkout-member');
    const checkout = document.getElementById('checkout-date');
    const due = document.getElementById('due-date');
    const dueHelp = document.getElementById('due-date-help');
    const setDefaultDueDate = (memberChanged = false) => {
        const hasMember = Boolean(member.value);
        const isStudent = hasMember && member.dataset.type === 'Student';
        due.required = Boolean(isStudent);
        if (memberChanged) due.dataset.touched = '';
        if (!hasMember) {
            due.required = false;
            if (memberChanged) due.value = '';
            dueHelp.textContent = 'Select a borrower to see the due-date requirement.';
            return;
        }
        dueHelp.textContent = isStudent ? 'Required for student loans.' : 'Staff loans default to one year; you can change this date.';
        if (isStudent) {
            if (memberChanged) { due.value = ''; due.dataset.touched = ''; }
            return;
        }
        if (due.dataset.touched === '1' || !checkout.value) return;
        const date = new Date(checkout.value + 'T12:00:00');
        date.setFullYear(date.getFullYear() + 1);
        due.value = date.toISOString().slice(0, 10);
    };
    member.addEventListener('change', () => setDefaultDueDate(true));
    checkout.addEventListener('change', setDefaultDueDate);
    due.addEventListener('input', () => { due.dataset.touched = '1'; });

    document.getElementById('library-checkout-form').addEventListener('submit', (event) => {
        const requiredCombos = [
            [document.querySelector('[data-combobox-input="checkout-member"]'), member],
            [document.querySelector('[data-combobox-input="checkout-copy"]'), document.getElementById('checkout-copy')],
        ];
        for (const [searchInput, hiddenValue] of requiredCombos) {
            if (!hiddenValue.value) {
                event.preventDefault();
                searchInput.setCustomValidity('Choose an item from the suggestions.');
                searchInput.reportValidity();
                searchInput.focus();
                return;
            }
        }
    });

    const loanSearch = document.getElementById('open-loan-search');
    const count = document.getElementById('open-loan-count');
    const empty = document.getElementById('loan-filter-empty');
    const rows = Array.from(document.querySelectorAll('.library-table tbody tr')).filter((row) => !row.querySelector('.library-empty'));
    loanSearch?.addEventListener('input', () => {
        const query = loanSearch.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach((row) => {
            const match = row.textContent.toLocaleLowerCase().includes(query);
            row.hidden = !match;
            if (match) visible++;
        });
        count.textContent = `${visible} ${visible === 1 ? 'loan' : 'loans'}`;
        empty.style.display = rows.length > 0 && visible === 0 ? 'block' : 'none';
    });
})();
</script>
<?php require BASE_PATH . '/views/library/_footer.php'; ?>
