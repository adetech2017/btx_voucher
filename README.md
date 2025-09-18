# BTX Voucher - Employee Expense Reimbursement System

A comprehensive Bitrix24 application for managing employee expense reimbursements with dynamic approval workflows.

## 🚀 Features

- **Dynamic Expense Categories** - Database-driven expense types and categories
- **Intelligent Approval Workflow** - Follows actual Bitrix24 organizational hierarchy
- **Receipt Management** - File upload with validation and requirements
- **Multi-Currency Support** - NGN, USD, EUR, and 11 other currencies
- **Real-time Notifications** - Approval status updates
- **Audit Trail** - Complete history of all expense changes
- **Policy Compliance** - Automated validation against company policies

## 📋 Requirements

- **PHP 8.2+**
- **MySQL 8.0+ / PostgreSQL 13+**
- **Composer 2.0+**
- **Node.js 18+ & NPM**
- **Bitrix24 Account** with admin access
- **SSL Certificate** (required for Bitrix24 webhooks)

## 🛠️ Installation

### 1. Clone Repository
```bash
git clone https://github.com/adetech2017/btx-voucher.git
cd btx-voucher
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Environment Setup
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Database Configuration
```bash
# Update .env with your database credentials
php artisan migrate
php artisan db:seed --class=ExpenseTypesAndCategoriesSeeder
```

### 5. Storage Setup
```bash
php artisan storage:link
```

## ⚙️ Configuration

### Bitrix24 Setup

1. **Create Bitrix24 Application:**
   - Go to Applications → Developer resources
   - Create new application with required scopes: `crm`, `catalog`, `lists`, `task`, `user`, `sonet_group`

2. **Update Environment Variables:**
```env
BITRIX24_CLIENT_ID=your_bitrix24_client_id
BITRIX24_CLIENT_SECRET=your_bitrix24_client_secret
```

3. **Configure Organizational Hierarchy:**
   - Set manager relationships in Bitrix24 (UF_HEAD fields)
   - Create proper department structure
   - Identify finance team members

## 🎯 Usage

### For Employees
1. **Submit Expense** - Create new expense with receipts
2. **Track Status** - Monitor approval progress
3. **Upload Receipts** - Add additional documentation

### For Managers
1. **Review Expenses** - View pending approvals
2. **Approve/Reject** - Process expense requests
3. **Add Comments** - Provide feedback on decisions

### For Finance Team
1. **Final Approval** - Process approved expenses for payment
2. **Generate Reports** - Export expense data
3. **Monitor Compliance** - Track policy violations

## 📊 Expense Categories

The system includes 9 main expense types with 60+ subcategories:

- **Travel & Transportation** (10 categories)
- **Meals & Entertainment** (7 categories)
- **Office Supplies & Equipment** (7 categories)
- **Training & Development** (7 categories)
- **Communication** (6 categories)
- **Marketing & Advertising** (6 categories)
- **Medical & Health** (5 categories)
- **Utilities & Services** (6 categories)
- **Other Business Expenses** (6 categories)

## 🔄 Approval Workflow

1. **Employee Submission** → Draft
2. **Manager Review** → Pending Manager
3. **Department Head** (if different) → Pending Department
4. **Finance Team** → Pending Finance
5. **Final Status** → Approved/Rejected

## 🔧 Development

### Running Locally
```bash
php artisan serve
npm run dev
```

### Testing
```bash
php artisan test
```

## 📦 Deployment

### Production Server
See [DEPLOYMENT.md](DEPLOYMENT.md) for detailed deployment instructions.

### Bitrix24 Marketplace
See [MULTI_TENANT_ARCHITECTURE.md](MULTI_TENANT_ARCHITECTURE.md) for marketplace deployment.

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License.

## 🆘 Support

- **Documentation:** Check the docs directory
- **Issues:** Use GitHub Issues for bug reports
- **Email:** adetech2017@gmail.com

## 🏗️ Architecture

- **Framework:** Laravel 12.0
- **Frontend:** Vanilla JavaScript with Bitrix24 BX24 API
- **Database:** MySQL with Eloquent ORM
- **File Storage:** Laravel Storage with public disk
- **API:** RESTful API with JSON responses

## 🔐 Security

- CSRF protection on web routes
- Input validation and sanitization
- File upload restrictions and validation
- Audit trail for all operations
- Role-based access control

---

**Built with ❤️ for efficient expense management**
