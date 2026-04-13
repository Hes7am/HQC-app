# HQC — Halal Quality Control
## Document Management System v3.0

### Overview
A complete web-based document management system for Halal certification bodies, built with PHP 8.1, MySQL, and modern CSS/JavaScript.

---

### New Features in v3.0

#### 1. Unique Customer Code System
- Auto-generated codes in format: `HQC-[COUNTRY]-[YEAR]-[SEQUENCE]`
- Example: `HQC-NL-2024-0001`
- Sequential numbering per country per year
- Prevents duplicates with database-level locking

#### 2. HAP Checklist (F0427)
- Full 36-question Halal Assurance Programme checklist
- Based on official HQC F0427 Rev. Feb 2025
- 10 criteria sections: General Prerequisites, Halal Policy, Management Team, Training, Internal Audit, Ingredients, Production, Storage/Packaging, Transportation, Hygiene
- Response options: Yes / No / N/A / Insufficient
- Notes/evidence field per question
- Progress tracker (0/36 answered)
- Save as Draft or Submit
- Linked to client records

#### 3. Enhanced Certification Workflow (P04)
- Full 14-step certification process per P04 procedure:
  - S01: Application Received
  - S02: Application Review
  - S03: Contract Signed
  - S04: Invoice Issued
  - S05: Audit Planning (F0401)
  - S06: Stage 1 — Document Review
  - S07: Stage 2 — On-site Audit
  - S08: HAP Checklist Completed (F0427)
  - S09: NCR Issued (if applicable)
  - S10: Corrective Actions Verified
  - S11: DMC Review
  - S12: Certification Decision
  - S13: Certificate Issued
  - S14: Surveillance Audit
- Status tracking: Pending / In Progress / Completed / Skipped / Failed
- Direct links to relevant forms at each step

#### 4. Arabic Translation (RTL)
- Full Arabic translation of all interface elements
- RTL (Right-to-Left) layout support
- Language switcher: EN | AR | NL
- Session-based language persistence

#### 5. Halal Standards Reference
- 29 international Halal standards across 5 categories:
  - UAE Standards (UAE.S series)
  - GSO Standards (Gulf Standards Organization)
  - OIC/SMIIC Standards
  - ISO/IEC Standards
  - National Standards (Malaysia, Indonesia)
- Search and filter by category
- Standard codes, names, and descriptions

---

### Installation

#### Requirements
- PHP 8.1+
- MySQL 8.0+
- Apache 2.4+ or Nginx

#### Setup Steps
1. Upload all files to your web server
2. Create a MySQL database named `halal`
3. Import `database.sql`: `mysql halal < database.sql`
4. Update `includes/config.php` with your database credentials
5. Set document root to the website folder
6. Visit `/login.php` to access the system

#### Default Login
- Username: `admin`
- Password: `admin123`

---

### File Structure
```
halal/
├── assets/
│   ├── css/
│   │   ├── main.css          # Main stylesheet
│   │   └── rtl.css           # Arabic RTL styles
│   └── js/
│       └── main.js           # JavaScript
├── certificates/             # Certificate management
├── clients/                  # Client management
├── complaints/               # Complaints & appeals
├── forms/
│   ├── checklist.php         # HAP Checklist F0427
│   └── ...                   # Other forms
├── includes/
│   ├── config.php            # Configuration & translations
│   ├── header.php            # Navigation header
│   └── footer.php            # Footer
├── invoices/                 # Invoice management
├── print/                    # Print templates
├── records/                  # Records overview pages
├── standards/
│   └── index.php             # Halal Standards reference
├── users/                    # User management
├── workflow/
│   ├── index.php             # Workflow overview
│   └── view.php              # 14-step client workflow
├── database.sql              # Full database schema + data
├── index.php                 # Dashboard
├── lang.php                  # Language switcher
├── login.php                 # Login page
└── logout.php                # Logout
```

---

### Database Tables
- `clients` — Client/company records with unique codes
- `customer_code_sequence` — Sequential code generation
- `certificates` — Halal certificates
- `application_forms` — F0422 application forms
- `audit_plans` — F0401 audit planning
- `ncr_audit_reports` — F0436 NCR reports
- `dmc_reports` — F0403 DMC decision reports
- `sampling_forms` — F0449 sampling forms
- `halal_master_tables` — F0438 halal master tables
- `pork_free_declarations` — F0451 declarations
- `material_declarations` — F0439 material declarations
- `audit_attendance` — Audit attendance records
- `checklist_submissions` — F0427 HAP checklist submissions
- `checklist_answers` — Individual checklist answers
- `certification_workflow` — 14-step workflow tracking
- `halal_standards` — Halal standards reference database
- `complaints` — Complaints and appeals
- `invoices` — Invoice records
- `users` — System users

---

### Support
For technical support, contact your system administrator.

© 2026 Halal Quality Control — All rights reserved
