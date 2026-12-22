@verbatim
// Bilingual Localization Engine (Arabic / English) with RTL/LTR Support
const I18N = {
  ar: {
    // Brand & Shell
    brand_name: 'بيوتي إيطالي',
    brand_sub: 'نظام المصنع ERP',
    all_operations: 'كافة العمليات',
    role_view: 'عرض {{role}}',
    gmp_badge: 'GMP ISO 22716',
    mysql_connected: 'متصل بقاعدة البيانات',
    live: 'مباشر',
    search_placeholder: 'ابحث عن التشغيلات، التركيبات، الدفعات في قاعدة البيانات...',
    scan_qr_btn: 'مسح QR / باركود',
    plant_name: 'إيطاليا · المصنع الرئيسي',
    active_role: 'الدور النشط',
    switch_role_head: 'تبديل صلاحية المستخدم (RBAC)',
    switched_to: 'تم التبديل إلى {{role}}',
    rbac_active: 'صلاحيات RBAC نشطة',
    lang_label: 'English',
    lang_code: 'EN',

    // Navigation
    nav_dashboard: 'مركز القيادة والسايكل',
    nav_procurement: '١. المشتريات والاستلام',
    nav_inventory: '٢. المخزون واللوتات',
    nav_formulation: '٣. التركيبات والجاهزية',
    nav_dispensing: '٤. التصنيع والوزن',
    nav_quality: '٥. الجودة والإفراج',
    nav_vision_qc: '٥ب. فحص الجودة البصري (AI)',
    nav_trace: '٦. المبيعات والتتبع',
    nav_sales_ai: '٧. توقعات المبيعات (AI)',
    nav_rag_ai: '٨. المساعد الفني (AI)',
    nav_admin: 'الإدارة وسجل التدقيق',
    logout: 'تسجيل الخروج',

    // Roles
    role_Admin: 'المدير العام',
    role_Admin_label: 'إشراف كامل على النظام',
    role_Admin_detail: 'جميع الوحدات الخاضعة للرقابة والصلاحيات الإدارية مفعّلة على قاعدة البيانات.',
    'role_Warehouse Operator': 'أمين المخزن',
    'role_Warehouse Operator_label': 'مساحة عمل المستودع',
    'role_Warehouse Operator_detail': 'استلام المواد، إدارة المواقع التخزينية، ومراجعة تنبيهات FEFO والحجر الصحي.',
    'role_Procurement Specialist': 'مسؤول المشتريات',
    'role_Procurement Specialist_label': 'مساحة عمل المشتريات',
    'role_Procurement Specialist_detail': 'إدارة الموردين والمواد الموردة وأوامر الشراء والأسعار والفواتير.',
    'role_R&D Chemist': 'كيميائي البحث والتطوير',
    'role_R&D Chemist_label': 'مساحة البحث والتطوير',
    'role_R&D Chemist_detail': 'إنشاء إصدارات التركيبات وتمرير المواصفات عبر دورة الاعتماد.',
    'role_Shopfloor Operator': 'مشغل خط الإنتاج',
    'role_Shopfloor Operator_label': 'وضع التابلت لصالة الإنتاج',
    'role_Shopfloor Operator_detail': 'أزرار لمس كبيرة وتسلسل الصرف والوزن النشط مع الميزان الرقمي.',
    'role_QC Lab Analyst': 'محلل مختبر الجودة',
    'role_QC Lab Analyst_label': 'مساحة مختبر الجودة',
    'role_QC Lab Analyst_detail': 'تسجيل نتائج الفحوصات المخبرية وإرسال العينات المكتملة لضمان الجودة.',
    'role_QA Manager': 'مدير ضمان الجودة',
    'role_QA Manager_label': 'مساحة الإفراج والاعتماد',
    'role_QA Manager_detail': 'مراجعة السجلات المكتملة وتطبيق التوقيعات الإلكترونية الملزمة قانونياً.',

    // Statuses & Categories
    status_Approved: 'معتمد',
    status_Quarantine: 'حجر صحي',
    status_Rejected: 'مرفوض',
    status_Pending: 'قيد الانتظار',
    status_Released: 'تم الإفراج',
    'status_In Progress': 'قيد التشغيل',
    status_Completed: 'مكتمل',
    status_Draft: 'مسودة',
    status_Paid: 'مدفوعة',
    status_Unpaid: 'غير مدفوعة',
    status_Partial: 'مدفوعة جزئياً',
    status_Issued: 'صادر',
    status_Received: 'مستلم',
    status_Active: 'نشط',
    status_Inactive: 'غير نشط',
    status_Pass: 'مطابق',
    status_Fail: 'غير مطابق',
    status_Review: 'قيد المراجعة',
    cat_RM: 'مادة خام',
    cat_PK: 'تعبئة وتغليف',
    cat_FG: 'منتج نهائي',
    cat_Bulk: 'سائب / بالك',

    // Common UI
    close: 'إغلاق',
    cancel: 'إلغاء',
    save: 'حفظ',
    delete: 'حذف',
    edit: 'تعديل',
    add: 'إضافة',
    create: 'إنشاء',
    search: 'بحث',
    filter: 'تصفية',
    all: 'الكل',
    print_pdf: 'طباعة / تصدير PDF',
    loading: 'جاري التحميل...',
    no_data: 'لا توجد بيانات متاحة',
    actions: 'إجراءات',
    details: 'التفاصيل',
    confirm: 'تأكيد',
    total: 'الإجمالي',
    date: 'التاريخ',
    notes: 'ملاحظات',

    // Omnibox & Scanner
    omni_placeholder: 'ابحث عن التشغيلات، التركيبات، الدفعات، المواد، عينات الجودة... (ESC للإغلاق)',
    omni_searching: 'جاري البحث...',
    omni_all: 'كل النتائج',
    omni_formulations: '🧪 التركيبات',
    omni_lots: '📦 التشغيلات',
    omni_batches: '⚖ الدفعات',
    omni_items: '🏷 المواد',
    omni_empty: 'لم يتم العثور على سجلات مطابقة لـ',
    omni_suggestions: '⚡ اقتراحات سريعة من المصنع:',
    scan_title: 'استوديو المسح الضوئي والباركود / QR',
    scan_sub: 'ماسح الكاميرا المباشر · متوافق مع الجوال والكمبيوتر',
    scan_standby: 'منظار الليزر في وضع الاستعداد',
    scan_standby_hint: 'اضغط "تشغيل الكاميرا" أدناه للمسح عبر الويب كام أو الهاتف',
    scan_start_cam: '📷 تشغيل الكاميرا',
    scan_stop_cam: '⏹️ إيقاف الكاميرا',
    scan_switch_cam: '🔄 تبديل الكاميرا',
    scan_cam_back: 'خلفية',
    scan_cam_front: 'أمامية',
    scan_upload_img: '🖼️ رفع صورة',
    scan_upload_pdf: '📄 رفع ملف PDF',
    scan_manual_label: 'نتيجة المسح / إدخال الباركود يدوياً',
    scan_manual_ph: 'امسح أو اكتب الباركود (مثال: GLY-8821-IT أو FRM-SC-0042)',
    scan_decoding: 'جاري فك الشفرة...',
    scan_lookup: 'بحث وتحقق',
    scan_presets: '🏭 أو اختبر بطاقات المصنع الجاهزة:',
    scan_error: 'خطأ في المسح:',
    scan_not_found: 'تعذر العثور على باركود أو QR صالح في هذا الملف.',
  },
  en: {
    brand_name: 'Beauty Italy',
    brand_sub: 'Factory ERP',
    all_operations: 'ALL OPERATIONS',
    role_view: '{{role}} VIEW',
    gmp_badge: 'GMP ISO 22716',
    mysql_connected: 'MySQL Connected',
    live: 'Live',
    search_placeholder: 'Search lots, batches, formulations in MySQL...',
    scan_qr_btn: 'Scan QR / Barcode',
    plant_name: 'IT · Main Plant',
    active_role: 'Active role',
    switch_role_head: 'SWITCH USER ROLE (RBAC)',
    switched_to: 'Switched to {{role}}',
    rbac_active: 'RBAC MYSQL ACTIVE',
    lang_label: 'العربية',
    lang_code: 'AR',

    nav_dashboard: 'Cycle Command Center',
    nav_procurement: '1. Procurement & Receipt',
    nav_inventory: '2. Inventory & Lots',
    nav_formulation: '3. Formulation & BOM',
    nav_dispensing: '4. Production & Weighing',
    nav_quality: '5. Quality & Release',
    nav_vision_qc: '5B. AI Vision QC',
    nav_trace: '6. Sales & Traceability',
    nav_sales_ai: '7. AI Sales Forecast',
    nav_rag_ai: '8. RAG Assistant',
    nav_admin: 'Admin & Audit Trail',
    logout: 'Sign Out',

    role_Admin: 'Admin',
    role_Admin_label: 'Full system oversight',
    role_Admin_detail: 'All controlled modules and administrative permissions are active on MySQL.',
    'role_Warehouse Operator': 'Warehouse Operator',
    'role_Warehouse Operator_label': 'Warehouse workspace',
    'role_Warehouse Operator_detail': 'Receive materials, manage locations, and review FEFO and quarantine alerts.',
    'role_Procurement Specialist': 'Procurement Specialist',
    'role_Procurement Specialist_label': 'Procurement workspace',
    'role_Procurement Specialist_detail': 'Manage suppliers, what they supply, purchase orders, prices and invoices.',
    'role_R&D Chemist': 'R&D Chemist',
    'role_R&D Chemist_label': 'R&D controlled workspace',
    'role_R&D Chemist_detail': 'Create formula revisions and route specifications through approval.',
    'role_Shopfloor Operator': 'Shopfloor Operator',
    'role_Shopfloor Operator_label': 'Shopfloor tablet mode',
    'role_Shopfloor Operator_detail': 'Large touch controls and the active dispensing sequence are prioritized.',
    'role_QC Lab Analyst': 'QC Lab Analyst',
    'role_QC Lab Analyst_label': 'Laboratory testing workspace',
    'role_QC Lab Analyst_detail': 'Record controlled results and submit completed samples to QA.',
    'role_QA Manager': 'QA Manager',
    'role_QA Manager_label': 'QA disposition workspace',
    'role_QA Manager_detail': 'Review completed records and apply legally binding release signatures.',

    status_Approved: 'Approved',
    status_Quarantine: 'Quarantine',
    status_Rejected: 'Rejected',
    status_Pending: 'Pending',
    status_Released: 'Released',
    'status_In Progress': 'In Progress',
    status_Completed: 'Completed',
    status_Draft: 'Draft',
    status_Paid: 'Paid',
    status_Unpaid: 'Unpaid',
    status_Partial: 'Partial',
    status_Issued: 'Issued',
    status_Received: 'Received',
    status_Active: 'Active',
    status_Inactive: 'Inactive',
    status_Pass: 'Pass',
    status_Fail: 'Fail',
    status_Review: 'Review',
    cat_RM: 'Raw Material',
    cat_PK: 'Packaging',
    cat_FG: 'Finished Good',
    cat_Bulk: 'Bulk',

    close: 'Close',
    cancel: 'Cancel',
    save: 'Save',
    delete: 'Delete',
    edit: 'Edit',
    add: 'Add',
    create: 'Create',
    search: 'Search',
    filter: 'Filter',
    all: 'All',
    print_pdf: 'Print / Save PDF',
    loading: 'Loading...',
    no_data: 'No data available',
    actions: 'Actions',
    details: 'Details',
    confirm: 'Confirm',
    total: 'Total',
    date: 'Date',
    notes: 'Notes',

    omni_placeholder: 'Search lots, formulations, batches, items, QC samples... (Press ESC to close)',
    omni_searching: 'Searching...',
    omni_all: 'All Results',
    omni_formulations: '🧪 Formulations',
    omni_lots: '📦 Lots',
    omni_batches: '⚖ Batches',
    omni_items: '🏷 Materials',
    omni_empty: 'No records found matching',
    omni_suggestions: '⚡ Quick Factory Suggestions:',
    scan_title: 'Optical Barcode & QR Scanner Studio',
    scan_sub: 'Live Camera Hardware Scanner · Mobile & Desktop Compatible',
    scan_standby: 'Laser Viewfinder Standby',
    scan_standby_hint: 'Click "Start Camera" below to scan with webcam or phone',
    scan_start_cam: '📷 Start Camera',
    scan_stop_cam: '⏹️ Stop Camera',
    scan_switch_cam: '🔄 Switch Camera',
    scan_cam_back: 'Back',
    scan_cam_front: 'Front',
    scan_upload_img: '🖼️ Upload Image',
    scan_upload_pdf: '📄 Upload PDF',
    scan_manual_label: 'Scan Result / Manual Barcode Input',
    scan_manual_ph: 'Scan or type barcode (e.g. GLY-8821-IT, LOT:GLY-8821-IT, FRM-SC-0042)',
    scan_decoding: 'Decoding...',
    scan_lookup: 'Lookup & Verify',
    scan_presets: '🏭 Or Test Factory Scanned Physical Tags:',
    scan_error: 'Scan Error:',
    scan_not_found: 'Could not find a valid barcode or QR code in this image.',
  }
};

window.__ERP_LANG__ = localStorage.getItem('bif_lang') || 'ar';
document.documentElement.lang = window.__ERP_LANG__;
document.documentElement.dir = window.__ERP_LANG__ === 'ar' ? 'rtl' : 'ltr';

const LangContext = createContext({
  lang: window.__ERP_LANG__,
  setLang: () => {},
  isAr: window.__ERP_LANG__ === 'ar',
  t: (k) => k,
  L: (arText, enText) => (window.__ERP_LANG__ === 'ar' ? arText : enText),
});

function translateFromDict(lang, key, vars) {
  const dict = I18N[lang] || I18N.ar;
  let str = dict[key] !== undefined ? dict[key] : (I18N.en[key] !== undefined ? I18N.en[key] : key);
  if (vars) {
    Object.keys(vars).forEach(v => {
      str = str.replace(new RegExp(`\\{\\{${v}\\}\\}`, 'g'), vars[v]);
    });
  }
  return str;
}

window.trStatus = function(status, langOverride) {
  const lang = langOverride || window.__ERP_LANG__ || 'ar';
  if (!status) return '';
  const key = 'status_' + status;
  const dict = I18N[lang] || I18N.ar;
  return dict[key] || status;
};

window.trRole = function(role, langOverride) {
  const lang = langOverride || window.__ERP_LANG__ || 'ar';
  const dict = I18N[lang] || I18N.ar;
  return dict['role_' + role] || role;
};

window.trCat = function(cat, langOverride) {
  const lang = langOverride || window.__ERP_LANG__ || 'ar';
  const dict = I18N[lang] || I18N.ar;
  return dict['cat_' + cat] || cat;
};

function useLang() {
  return useContext(LangContext);
}
@endverbatim