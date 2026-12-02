(() => {
    'use strict';

    const supportedPages = new Set([
        '/students',
        '/teachers',
        '/classes',
        '/subjects',
        '/timetable',
        '/grading',
        '/assessments',
        '/transcripts',
        '/attendance',
        '/discipline',
        '/finance/fees',
        '/finance/invoices',
        '/finance/reports',
        '/messages',
        '/announcements',
        '/sms',
        '/reports/academic',
        '/reports/analytics',
        '/hr/staff',
        '/hr/payroll',
        '/hr/leave',
        '/system/users',
        '/system/audit-logs'
    ]);

    const pagePath = window.location.pathname.replace(/\/+$/, '') || '/';
    const pageContent = document.querySelector('.page-content');
    const isAssessmentPage = pagePath.startsWith('/assessments/');
    const isAssessmentResultsPage = /^\/assessments\/\d+\/results$/.test(pagePath);
    const isMarksSheet = /^\/assessments\/\d+\/marks$/.test(pagePath);
    if ((!supportedPages.has(pagePath) && !isAssessmentPage) || !pageContent) {
        return;
    }

    const tables = Array.from(pageContent.querySelectorAll('table'));
    tables.forEach(markActionColumns);

    const toolbar = document.createElement('div');
    toolbar.className = 'page-export-toolbar';
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', 'Print and export page data');

    // These management lists use page-specific actions instead of the generic export toolbar.
    const usesPageSpecificActions = ['/students', '/teachers', '/classes'].includes(pagePath)
        || isAssessmentResultsPage;
    if (!usesPageSpecificActions && !isMarksSheet) {
        const printButton = createButton(pagePath === '/finance/invoices' ? 'Print Student List' : 'Print Page', 'page-export-button');
        printButton.addEventListener('click', () => window.print());
        toolbar.appendChild(printButton);
    }

    const hasPageData = tables.some(table => table.querySelector('tr'))
        || pageContent.querySelector('canvas')
        || pagePath === '/messages'
        || pagePath === '/announcements';
    if (hasPageData && !usesPageSpecificActions) {
        const excelButton = createButton(pagePath === '/finance/invoices' ? 'Download Student CSV' : 'Download Excel (CSV)', 'page-export-button page-export-button--secondary');
        excelButton.addEventListener('click', () => downloadPageData(tables));
        toolbar.appendChild(excelButton);
    }

    if (toolbar.childElementCount > 0) {
        pageContent.insertBefore(toolbar, pageContent.firstChild);
    }

    function createButton(label, className) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        return button;
    }

    function markActionColumns(table) {
        const headerRow = table.querySelector('thead tr') || table.querySelector('tr');
        if (!headerRow) {
            return;
        }

        Array.from(headerRow.cells).forEach((cell, index) => {
            if (!/\bactions?\b|\boptions?\b/i.test(cell.textContent.trim())) {
                return;
            }
            Array.from(table.rows).forEach(row => {
                if (row.cells[index]) {
                    row.cells[index].classList.add('page-export-action-column');
                }
            });
        });
    }

    function downloadPageData(exportTables) {
        const sections = exportTables.map(tableSection).filter(Boolean);

        if (pageContent.querySelector('canvas')) {
            sections.push(...chartSections());
        }
        if (pagePath === '/messages') {
            sections.push(...messageSections());
        }
        if (pagePath === '/announcements') {
            sections.push(...announcementSections());
        }

        const lines = [];
        sections.forEach((section, index) => {
            if (index > 0) {
                lines.push('');
            }
            if (section.title) {
                lines.push(toCsvRow([section.title]));
            }
            lines.push(toCsvRow(section.headers));
            section.rows.forEach(row => lines.push(toCsvRow(row)));
        });

        if (sections.length === 0) {
            window.alert('There is no page data available to export.');
            return;
        }

        const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
            type: 'text/csv;charset=utf-8'
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = fileName();
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    }

    function tableSection(table) {
        const headerRow = table.querySelector('thead tr') || table.querySelector('tr');
        if (!headerRow) {
            return null;
        }

        const excludedColumns = new Set(
            Array.from(headerRow.cells)
                .map((cell, index) => /\bactions?\b|\boptions?\b/i.test(cell.textContent.trim()) ? index : -1)
                .filter(index => index !== -1)
        );
        const headers = Array.from(headerRow.cells)
            .filter((_, index) => !excludedColumns.has(index))
            .map(cell => cellValue(cell));
        const rows = Array.from(table.querySelectorAll('tbody tr'))
            .filter(isVisible)
            .map(row => Array.from(row.cells)
                .filter((_, index) => !excludedColumns.has(index))
                .map(cell => cellValue(cell)))
            .filter(row => row.some(value => value !== ''));

        if (!headers.some(value => value !== '') && rows.length === 0) {
            return null;
        }
        return {title: tableTitle(table), headers, rows};
    }

    function chartSections() {
        if (!window.Chart || typeof window.Chart.getChart !== 'function') {
            return [];
        }
        return Array.from(pageContent.querySelectorAll('canvas')).map(canvas => {
            const chart = window.Chart.getChart(canvas);
            if (!chart || !Array.isArray(chart.data.labels) || !Array.isArray(chart.data.datasets)) {
                return null;
            }
            const headers = ['Category', ...chart.data.datasets.map((dataset, index) => dataset.label || `Series ${index + 1}`)];
            const rows = chart.data.labels.map((label, rowIndex) => [
                String(label ?? ''),
                ...chart.data.datasets.map(dataset => {
                    const value = dataset.data[rowIndex];
                    return value === null || value === undefined ? '' : String(value);
                })
            ]);
            return {title: tableTitle(canvas), headers, rows};
        }).filter(Boolean);
    }

    function messageSections() {
        const sections = [];
        const conversations = Array.from(pageContent.querySelectorAll('.conversation-item'))
            .filter(isVisible)
            .map(item => {
                const paragraphs = Array.from(item.querySelectorAll('p'));
                return [
                    paragraphs[0]?.innerText.trim() || '',
                    paragraphs[1]?.innerText.trim() || '',
                    paragraphs[2]?.innerText.trim() || ''
                ];
            });
        if (conversations.length > 0) {
            sections.push({
                title: 'Conversations',
                headers: ['Contact', 'Last message', 'Date'],
                rows: conversations
            });
        }

        const messages = Array.from(pageContent.querySelectorAll('#messagesContainer > div'))
            .filter(isVisible)
            .map(item => {
                const paragraphs = Array.from(item.querySelectorAll('p'));
                return [paragraphs[0]?.innerText.trim() || '', paragraphs[1]?.innerText.trim() || ''];
            })
            .filter(row => row.some(value => value !== ''));
        if (messages.length > 0) {
            sections.push({
                title: 'Selected Conversation',
                headers: ['Message', 'Time'],
                rows: messages
            });
        }
        return sections;
    }

    function announcementSections() {
        const rows = Array.from(pageContent.querySelectorAll('.announcement-card'))
            .filter(isVisible)
            .map(card => {
                const badges = Array.from(card.querySelectorAll('span')).map(span => span.innerText.trim());
                const paragraphs = Array.from(card.querySelectorAll('p')).map(paragraph => paragraph.innerText.trim());
                return [
                    card.querySelector('h3')?.innerText.trim() || '',
                    badges[0] || '',
                    badges[1] || '',
                    paragraphs[0] || '',
                    paragraphs[1] || ''
                ];
            });
        return rows.length === 0 ? [] : [{
            title: 'Announcements',
            headers: ['Title', 'Priority', 'Audience', 'Message', 'Posted'],
            rows
        }];
    }

    function isVisible(element) {
        return element.getClientRects().length > 0
            && window.getComputedStyle(element).display !== 'none'
            && window.getComputedStyle(element).visibility !== 'hidden'
            && element.getAttribute('aria-hidden') !== 'true';
    }

    function cellValue(cell) {
        const exportValue = cell.getAttribute('data-export-value');
        if (exportValue !== null) {
            return exportValue.trim();
        }
        const select = cell.querySelector('select');
        if (select) {
            return select.selectedOptions.length ? select.selectedOptions[0].textContent.trim() : '';
        }

        const checkbox = cell.querySelector('input[type="checkbox"], input[type="radio"]');
        if (checkbox) {
            return checkbox.checked ? (checkbox.value || 'Yes') : 'No';
        }

        const input = cell.querySelector('input:not([type="hidden"]):not([type="password"]):not([type="file"])');
        if (input) {
            return input.value.trim();
        }

        const textarea = cell.querySelector('textarea');
        const value = (textarea ? textarea.value : cell.innerText || cell.textContent || '').trim();
        if (pagePath === '/finance/invoices' && /^KES\s/i.test(value)) {
            return value.replace(/^KES\s*/i, '').replace(/,/g, '').trim();
        }
        return value;
    }

    function toCsvRow(values) {
        return values.map(value => {
            let text = String(value).replace(/\r\n?/g, '\n').trim();
            if (/^[\t\r ]*[=+@]/.test(text) || /^-(?!\d+(?:\.\d+)?$)/.test(text)) {
                text = "'" + text;
            }
            return '"' + text.replace(/"/g, '""') + '"';
        }).join(',');
    }

    function tableTitle(table) {
        let current = table;
        while (current && current !== pageContent) {
            const heading = current.querySelector(':scope > h2, :scope > h3, :scope > h4');
            if (heading && heading.textContent.trim()) {
                return heading.textContent.trim();
            }
            current = current.parentElement;
        }
        return '';
    }

    function fileName() {
        const title = (document.title || 'school-data')
            .replace(/\s*[-|]\s*EBAS SOFTWARES\s*$/i, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '') || 'school-data';
        return title + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    }
})();
