<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Bulk Import Marks</h1>
        <p style="font-size:.8rem;color:#666;">Import marks from Excel or CSV file</p>
    </div>
    <a href="/grading/grade-class" style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.5rem 1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.85rem;">← Back to Grading</a>
</div>

<!-- Import Instructions -->
<div style="background:#f0faf5;border-left:4px solid #087A48;padding:1.25rem;border-radius:5px;margin-bottom:1.5rem;">
    <h3 style="font-size:.95rem;font-weight:700;color:#087A48;margin-bottom:.75rem;">📋 Import Instructions</h3>
    <ul style="font-size:.85rem;color:#555;margin:0;padding-left:1.5rem;">
        <li style="margin-bottom:.5rem;">Download a template with student admission numbers</li>
        <li style="margin-bottom:.5rem;">Enter marks in the 'marks' column</li>
        <li style="margin-bottom:.5rem;">Optionally add comments in the 'comment' column</li>
        <li style="margin-bottom:.5rem;">Save as CSV or XLSX</li>
        <li>Upload the file below</li>
    </ul>
</div>

<!-- Upload Section -->
<div style="background:#fff;border:2px dashed #087A48;border-radius:8px;padding:2rem;text-align:center;margin-bottom:1.5rem;">
    <div style="margin-bottom:1rem;">
        <svg style="width:48px;height:48px;color:#087A48;margin:0 auto;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
    </div>
    <h3 style="font-size:1rem;font-weight:700;color:#374151;margin-bottom:.5rem;">Upload Marks File</h3>
    <p style="font-size:.85rem;color:#666;margin-bottom:1.5rem;">Supported formats: CSV, XLSX</p>
    
    <form id="import-form" enctype="multipart/form-data" style="display:inline-block;width:100%;max-width:400px;">
        <input type="hidden" name="assessment_id" value="<?= (int)$assessment_id ?>">
        
        <div style="margin-bottom:1rem;">
            <input type="file" 
                name="marks_file" 
                accept=".csv,.xlsx,.xls"
                id="file-input"
                style="display:none;"
                onchange="handleFileSelect()"
            >
            <button type="button" 
                onclick="document.getElementById('file-input').click()"
                style="background:#087A48;color:#fff;border:none;padding:.75rem 2rem;border-radius:5px;font-weight:600;cursor:pointer;width:100%;">
                Choose File
            </button>
            <p id="file-name" style="font-size:.8rem;color:#666;margin-top:.5rem;">No file selected</p>
        </div>
        
        <button type="submit" id="import-btn" disabled
            style="background:#ccc;color:#999;border:none;padding:.75rem 2rem;border-radius:5px;font-weight:600;cursor:not-allowed;width:100%;">
            Import Marks
        </button>
    </form>
</div>

<!-- Template Download -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;text-align:center;">
    <p style="font-size:.85rem;color:#666;margin-bottom:1rem;">Don't have a template?</p>
    <a href="/grading/download-template?assessment_id=<?= $assessment_id ?>" 
       style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.5rem 1rem;border-radius:5px;text-decoration:none;font-weight:600;font-size:.85rem;display:inline-block;">
        ⬇ Download Template
    </a>
</div>

<!-- Results Section (hidden by default) -->
<div id="results-section" style="margin-top:2rem;display:none;">
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid #e5e7eb;">
            <h3 style="font-size:.95rem;font-weight:700;color:#087A48;">Import Results</h3>
        </div>
        <div style="padding:1.25rem;">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem;">
                <div style="text-align:center;padding:1rem;background:#f0faf5;border-radius:5px;">
                    <p style="font-size:.8rem;color:#666;">Successful</p>
                    <p style="font-size:1.5rem;font-weight:700;color:#059669;" id="success-count">0</p>
                </div>
                <div style="text-align:center;padding:1rem;background:#fef3c7;border-radius:5px;">
                    <p style="font-size:.8rem;color:#666;">Total</p>
                    <p style="font-size:1.5rem;font-weight:700;color:#d97706;" id="total-count">0</p>
                </div>
                <div style="text-align:center;padding:1rem;background:#fee2e2;border-radius:5px;">
                    <p style="font-size:.8rem;color:#666;">Failed</p>
                    <p style="font-size:1.5rem;font-weight:700;color:#ef4444;" id="failed-count">0</p>
                </div>
            </div>
            
            <div id="errors-list" style="max-height:300px;overflow-y:auto;"></div>
        </div>
    </div>
</div>

</div></div>

<script>
let selectedFile = null;

function handleFileSelect() {
    const input = document.getElementById('file-input');
    selectedFile = input.files[0];
    
    if (selectedFile) {
        document.getElementById('file-name').textContent = '✓ ' + selectedFile.name;
        document.getElementById('import-btn').disabled = false;
        document.getElementById('import-btn').style.background = '#087A48';
        document.getElementById('import-btn').style.color = '#fff';
        document.getElementById('import-btn').style.cursor = 'pointer';
    }
}

document.getElementById('import-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    if (!selectedFile) {
        alert('Please select a file');
        return;
    }
    
    const formData = new FormData();
    formData.append('assessment_id', document.querySelector('input[name="assessment_id"]').value);
    formData.append('marks_file', selectedFile);
    
    try {
        document.getElementById('import-btn').disabled = true;
        document.getElementById('import-btn').textContent = 'Processing...';
        
        const response = await fetch('/api/grading/bulk-import', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.results) {
            displayResults(data.results);
        } else {
            alert('Error: ' + (data.error || 'Unknown error'));
        }
    } catch (e) {
        alert('Error uploading file: ' + e.message);
    } finally {
        document.getElementById('import-btn').disabled = false;
        document.getElementById('import-btn').textContent = 'Import Marks';
    }
});

function displayResults(results) {
    document.getElementById('results-section').style.display = 'block';
    document.getElementById('success-count').textContent = results.success || 0;
    document.getElementById('failed-count').textContent = results.failed || 0;
    document.getElementById('total-count').textContent = (results.success || 0) + (results.failed || 0);
    
    if (results.errors && results.errors.length > 0) {
        const errorsList = document.getElementById('errors-list');
        errorsList.innerHTML = '<div style="margin-top:1rem;"><h4 style="font-size:.85rem;font-weight:700;color:#ef4444;margin-bottom:.5rem;">Errors:</h4>';
        
        results.errors.forEach(error => {
            errorsList.innerHTML += `<p style="font-size:.8rem;color:#666;margin-bottom:.25rem;">⚠ ${error}</p>`;
        });
        
        errorsList.innerHTML += '</div>';
    }
}
</script>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
