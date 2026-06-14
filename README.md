# MMI Core Financial Management System (CFMS)

**Military Medical Insurance (MMI)**  
**Comprehensive Core Financial Management System**

## Project Background
The system is developed for **Military Medical Insurance (MMI)**, established by Law No. N° 036/2022 of 09/12/2022.  
MMI is responsible for member registration, contribution collection, fund management, claims processing, and payment of medical benefits under the supervision of the National Bank of Rwanda and Ministry of Finance.

## Key Features
- Full **Double-Entry Accounting** (strictly enforced with triggers and live validation)
- **Native IFRS 17 Compliance** (GMM, PAA, VFA, CSM roll-forward, Risk Adjustment, LRC, LIC, disclosures)
- All requested modules: GL, AP, AR, Fixed Assets, Inventory/Stock, Procurement, Budget, Investment, HR, Document Tracking System (DTS)
- Hierarchical approval workflows (Initiation → Processing → Verification → Confirmation)
- Email notification system for registrations and transaction confirmations
- Beautiful, professional interface using Sky Blue (#00BFFF), Greenish Blue (#20B2AA), White, with Red/Black accents
- All required reports: Balance Sheet, Income & Expenditure, Trial Balance, Cash Flow, Changes in Equity, Ratio Analysis, Asset Schedule (with auto depreciation), Stock Reports, Journal List, Vendor/Client Statements, etc.
- Role-Based Access Control (RBAC) with multiple authority levels
- High security: Immutable audit trail, prepared statements, encryption ready
- One-click backup framework
- Scalable for 500+ concurrent users

## Installation
1. Copy all files to `C:\xampp\htdocs\mmi_cfms`
2. Place your `logo.jpg` in `assets/images/logo.jpg`
3. Run the full `database/schema.sql` in phpMyAdmin
4. Default credentials:
   - **Username**: `admin`
   - **Password**: `admin123` (Change immediately after first login!)

Access the system at: `http://localhost/mmi_cfms`

## Folder Structure Highlights
- `index.php` – Professional login page
- `admin/dashboard.php` – Main dashboard with KPI carousel slides
- `modules/` – All functional modules
- `reports/` – All financial and IFRS 17 reports
- `assets/css/style.css` – MMI theme (Sky Blue / Greenish Blue)

## Compliance & Security
- Fully IFRS 17 compliant without external tools
- Strict double-entry principle enforced at database and application level
- Multi-level approvals and segregation of duties
- Compliance with Rwanda data protection laws and MMI cybersecurity policies

## Support
- 6 months development + 6 months free post-go-live support (as per RFP)

**Note**: This system is confidential and contains sensitive military medical insurance data.

---
© 2026 Military Medical Insurance (MMI). All Rights Reserved.