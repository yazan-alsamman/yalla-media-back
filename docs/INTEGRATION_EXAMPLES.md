# أمثلة تكامل API — يلا ميديا CRM

القاعدة: `https://your-host/api` مع ترويسة `Authorization: Bearer {token}` و`Accept: application/json`.

## 1) طلب اشتراك عام (بدون تسجيل)

```http
POST /api/subscription-requests
Content-Type: application/json

{
  "name": "عميل تجريبي",
  "email": "lead@example.com",
  "phone": "+966500000000",
  "notes": "مهتم بباقة الإعلانات"
}
```

يُنشئ مهمة `subscription_intake` للمشرف (`admin`).

## 2) تسجيل دخول ثم الملف الشخصي

```http
POST /api/auth/login
{"email":"admin@example.com","password":"***"}

GET /api/auth/me
```

## 3) ربط طلب اشتراك بحساب عميل (مشرف)

بعد `POST /api/admin/users` لإنشاء عميل ومعرف `user_id`:

```http
POST /api/admin/subscription-requests/{id}/link-user
{"user_id": 42}
```

ثم إكمال مهمة `account_provisioning` من `/api/tasks/{id}/complete`.

## 4) تنبيهات العملاء

```http
GET /api/admin/client-alerts
```

## 5) التقرير اليومي (مشرف عام)

```http
GET /api/admin/daily-report
GET /api/admin/daily-report?date=2026-04-11
```

## 6) تعطيل التسجيل الذاتي للعملاء

في `.env`:

```env
YALLA_ALLOW_CUSTOMER_SELF_REGISTER=false
```

عندها يستخدم العميل المحمول طلب الاشتراك أو يستلم بيانات الدخول من المشرف.
