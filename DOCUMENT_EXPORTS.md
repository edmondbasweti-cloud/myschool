# Document exports and imports

The application uses mPDF for branded A4 PDF output and PhpSpreadsheet for formatted XLSX exports and validated student imports. The package metadata was checked before installation: mPDF 8.3.1 accepts PHP 8.0 through 8.5 minor releases, and PhpSpreadsheet 5.11 requires PHP ^8.2. The development workstation runs PHP 8.2; this does not substitute for a runtime test on the production cPanel PHP version.

School name, motto, school code, principal name, email, phone, and address saved from **System Settings → School Info** are stored in the private `storage/config/school.json` file and included in generated PDF letterheads when provided.

## cPanel deployment

1. Select PHP 8.5 for the site in cPanel's MultiPHP Manager. Enable `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `iconv`, `libxml`, `mbstring`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, `zip`, and `zlib`.
2. Deploy `composer.json` and `composer.lock`, then run `composer install --no-dev --optimize-autoloader` with the same PHP version selected for the site.
3. Configure `SCHOOL_NAME` and, optionally, `SCHOOL_LOGO_PATH` in `.env`. The logo path is relative to the application root, for example `public/assets/school-logo.png`; PNG and JPEG files up to 2 MB are supported.
4. Ensure the PHP process can write to `storage/cache/mpdf`. Keep `storage/` outside the web document root.
5. Create the database and grant the configured database user privileges in cPanel, then run `php database/migrate.php`. The migration creates the three export/import permissions and grants them to Super Admin and Admin roles.
6. Run `php scripts/verify_document_export_environment.php` from cPanel Terminal using the PHP 8.5 binary selected for the website. It checks PHP extensions, PDF generation, XLSX read/write, and the mPDF temp directory.

The verification script is provided for deployment testing, but has not been run on the production cPanel host because this workspace has no access to that host. `composer check-platform-reqs` only verifies the local PHP CLI and its extensions.

## Permissions and data scope

- `students.export` gates student roster PDFs and workbooks.
- `students.import` gates the XLSX template, upload preview, and import commit.
- `finance.export` gates financial summaries and the invoice/payment/expense workbook.
- The UI hides operations without permission; controllers check permission before querying protected records, and the export/import services check again.
- Student imports are limited to 1,000 XLSX rows, preview all validation errors, reject formulas and duplicates, and commit all valid rows in one database transaction.
- Financial exports are limited to Admin and Super Admin by default. Change role grants only through the application's role/permission administration process.

## Page-level print and Excel-compatible downloads

The listed academic, attendance, finance, communication, reports, HR, and system pages include a **Print Page** action. Pages with tabular or chart data also include **Download Excel (CSV)**. The CSV opens in Excel but is not a native `.xlsx` workbook; it exports only data currently rendered on that page, excludes action columns, and neutralizes formula-like cell values. The Messages page exports the visible conversation list and currently selected conversation.

## Licensing note

mPDF is distributed under GPL-2.0-only. Review whether that license is compatible with the intended distribution of this proprietary application before deploying it.
