@verbatim
// Authentication Login Gate (Sanctum Token + Role-Based Factory Access)
function LoginGate({ lang, setLang, onLoginSuccess }) {
  const L = (ar, en) => (lang === 'ar' ? ar : en);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPass, setShowPass] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [showDemos, setShowDemos] = useState(false);

  const demoAccounts = [
    { role: L('المدير العام', 'Admin'), name: 'Marco Conti', email: 'admin@beautyitaly.it' },
    { role: L('المشتريات', 'Procurement'), name: 'Chiara Moretti', email: 'procurement@beautyitaly.it' },
    { role: L('أمين المخزن', 'Warehouse'), name: 'Giulia Romano', email: 'warehouse@beautyitaly.it' },
    { role: L('كيميائي R&D', 'R&D Chemist'), name: 'Dr. Sofia Bianchi', email: 'rnd@beautyitaly.it' },
    { role: L('مشغل الإنتاج', 'Shopfloor'), name: 'Matteo Ferri', email: 'operator@beautyitaly.it' },
    { role: L('معمل الجودة QC', 'QC Lab'), name: 'Luca Bellini', email: 'qc@beautyitaly.it' },
    { role: L('مدير ضمان الجودة QA', 'QA Manager'), name: 'Elena Rossi', email: 'qa@beautyitaly.it' },
  ];

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (submitting) return;
    setError('');
    setSubmitting(true);

    try {
      const { ok, data, errorMsg } = await apiJson('/api/v1/auth/login', {
        method: 'POST',
        body: JSON.stringify({
          email: email.trim(),
          password,
          device_name: 'beauty-italy-web',
        }),
      });

      if (!ok || !data?.token || !data?.user) {
        setError(errorMsg || L('بيانات الدخول غير صحيحة', 'Invalid credentials'));
        setSubmitting(false);
        return;
      }

      window.setAuthToken(data.token);
      onLoginSuccess(data.user);
    } catch (err) {
      setError(L('تعذر الاتصال بالسيرفر', 'Unable to reach ERP server'));
      setSubmitting(false);
    }
  };

  return (
    <div className="login-shell">
      <div className="login-card">
        <div className="login-hero">
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 12, marginBottom: 22 }}>
              <div className="brand-mark" style={{ width: 44, height: 44, fontSize: 22 }}>B</div>
              <div>
                <div style={{ fontSize: 18, fontWeight: 800, color: '#ffffff' }}>Beauty Italy Factory</div>
                <div style={{ fontSize: 11, color: 'var(--gold-bright)', letterSpacing: '1.1px', textTransform: 'uppercase', fontWeight: 700 }}>
                  {L('نظام التصنيع الدوائي والتجميلي ERP', 'GMP Manufacturing & ERP Core')}
                </div>
              </div>
            </div>

            <h2 style={{ fontSize: 24, fontWeight: 800, lineHeight: 1.35, color: '#ffffff', marginBottom: 10 }}>
              {L('منظومة تشغيل المصنع المتكاملة — من التركيبة حتى التسليم', 'Controlled Cosmetics Manufacturing — Formula to Cash')}
            </h2>
            <p style={{ fontSize: 13, color: '#c8bfc9', lineHeight: 1.6 }}>
              {L('وصول مؤمّن بصلاحيات الأقسام (RBAC)، تتبع كامل للتشغيلات، وتوقيع إلكتروني معتمد لضمان الجودة.', 'Role-based access control, immutable inventory ledger, FEFO lot allocation, and 21 CFR Part 11 electronic signatures.')}
            </p>

            <div className="login-hero-badges">
              <span className="login-pill">ISO 22716 GMP</span>
              <span className="login-pill">21 CFR Part 11</span>
              <span className="login-pill">FEFO Traceability</span>
            </div>

            <div className="login-feature-list">
              <div className="login-feature-item">
                <span style={{ color: '#34d399', fontWeight: 800 }}>✓</span>
                <div>
                  <strong style={{ display: 'block', color: '#f5f1ea' }}>{L('حجر صحي إلزامي للخامات', 'Mandatory Quarantine Gate')}</strong>
                  <span style={{ color: '#b4aab7', fontSize: 11 }}>{L('لا تدخل أي خامة خط الإنتاج قبل اعتماد معمل الجودة.', 'Raw materials cannot enter production until QC approved.')}</span>
                </div>
              </div>
              <div className="login-feature-item">
                <span style={{ color: '#d4af63', fontWeight: 800 }}>✓</span>
                <div>
                  <strong style={{ display: 'block', color: '#f5f1ea' }}>{L('فصل المهام والتدقيق الكامل', 'Segregation of Duties & Audit Trail')}</strong>
                  <span style={{ color: '#b4aab7', fontSize: 11 }}>{L('كل حركة مسجلة بالوقت والمستخدم، ولا يفرج المُصنّع عن تشغيلته.', 'Every action is audited; batch operators cannot QA-release their own batch.')}</span>
                </div>
              </div>
            </div>
          </div>

          <div style={{ fontSize: 11, color: '#9b919e', paddingTop: 18, borderTop: '1px solid rgba(255,255,255,0.08)' }}>
            Milano Production Facility · Controlled Core v2.0
          </div>
        </div>

        <div className="login-form-panel">
          <div className="login-mobile-brand">
            <div className="brand-mark" style={{ width: 38, height: 38, fontSize: 19 }}>B</div>
            <div>
              <strong style={{ display: 'block', fontSize: 15, color: 'var(--noir-950)' }}>Beauty Italy Factory</strong>
              <span style={{ fontSize: 10.5, fontWeight: 700, color: 'var(--gold-dark)' }}>ISO 22716 GMP · ERP Core</span>
            </div>
          </div>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 22, gap: 10 }}>
            <div>
              <span className="eyebrow">{L('بوابة الدخول الآمنة', 'SECURE PLANT ACCESS')}</span>
              <h1 style={{ fontSize: 22, fontWeight: 800, color: 'var(--noir-950)', margin: '4px 0 0' }}>
                {L('تسجيل الدخول للنظام', 'Sign in to Factory ERP')}
              </h1>
            </div>
            <button
              type="button"
              className="lang-toggle"
              onClick={() => setLang(lang === 'ar' ? 'en' : 'ar')}
            >
              <Icon name="globe" size={14}/>
              <span>{lang === 'ar' ? 'EN' : 'العربية'}</span>
            </button>
          </div>

          {error && <div className="login-error-box">⚠ {error}</div>}

          <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
            <div className="form-field" style={{ marginBottom: 0 }}>
              <label>{L('البريد الإلكتروني الوظيفي', 'Factory Email')}</label>
              <input
                type="email"
                required
                autoComplete="email"
                placeholder="name@beautyitaly.it"
                value={email}
                onChange={e => setEmail(e.target.value)}
              />
            </div>

            <div className="form-field" style={{ marginBottom: 0 }}>
              <label>{L('كلمة المرور', 'Password')}</label>
              <div style={{ display: 'flex', gap: 6 }}>
                <input
                  type={showPass ? 'text' : 'password'}
                  required
                  autoComplete="current-password"
                  placeholder="••••••••"
                  style={{ flex: 1 }}
                  value={password}
                  onChange={e => setPassword(e.target.value)}
                />
                <button
                  type="button"
                  className="btn-ghost"
                  onClick={() => setShowPass(s => !s)}
                  style={{ height: 38, padding: '0 12px' }}
                >
                  {showPass ? L('إخفاء', 'Hide') : L('إظهار', 'Show')}
                </button>
              </div>
            </div>

            <button
              type="submit"
              className="btn-primary"
              disabled={submitting}
              style={{ height: 42, fontSize: 13, marginTop: 4 }}
            >
              <Icon name="lock" size={15}/>
              <span>{submitting ? L('جاري التحقق...', 'Authenticating...') : L('دخول آمن إلى المصنع', 'Sign In to Plant')}</span>
            </button>
          </form>

          <div className="demo-accounts-box">
            <button
              type="button"
              className="btn-ghost"
              style={{ width: '100%', justifyContent: 'space-between', fontSize: 12 }}
              onClick={() => setShowDemos(d => !d)}
            >
              <span>🔑 {L('حسابات الأقسام التجريبية (اضغط للتعبئة)', 'Factory Department Accounts (Click to fill)')}</span>
              <span>{showDemos ? '▲' : '▼'}</span>
            </button>

            {showDemos && (
              <>
                <div className="demo-accounts-grid">
                  {demoAccounts.map(acc => (
                    <button
                      key={acc.email}
                      type="button"
                      className="demo-role-btn"
                      onClick={() => { setEmail(acc.email); setPassword('Password123!'); setError(''); }}
                    >
                      <strong>{acc.role}</strong>
                      <span>{acc.name} · {acc.email}</span>
                    </button>
                  ))}
                </div>
                <div style={{ fontSize: 11, color: 'var(--stone-500)', marginTop: 8, textAlign: 'center' }}>
                  {L('كلمة المرور الافتراضية للحسابات التجريبية:', 'Default seed password:')} <code>Password123!</code>
                </div>
              </>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
@endverbatim
