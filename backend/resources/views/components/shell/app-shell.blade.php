@verbatim
// Root Application Shell (Auth Session Bootstrap, Login Gate, RBAC Navigation, Profile Menu & Route Dispatcher)
function App() {
  const [lang, setLangState] = useState(() => localStorage.getItem('bif_lang') || 'ar');
  const [user, setUser] = useState(null);
  const [authChecking, setAuthChecking] = useState(true);
  const [page, setPage] = useState('dashboard');
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [profileOpen, setProfileOpen] = useState(false);
  const [showChangePass, setShowChangePass] = useState(false);
  const [passForm, setPassForm] = useState({ current_password: '', new_password: '', new_password_confirmation: '' });
  const [toast, setToast] = useState('');
  const [omniboxOpen, setOmniboxOpen] = useState(false);
  const [scannerOpen, setScannerOpen] = useState(false);
  const [targetEntityId, setTargetEntityId] = useState(null);

  const isAr = lang === 'ar';

  const setLang = (nextLang) => {
    setLangState(nextLang);
    window.__ERP_LANG__ = nextLang;
    localStorage.setItem('bif_lang', nextLang);
    document.documentElement.lang = nextLang;
    document.documentElement.dir = nextLang === 'ar' ? 'rtl' : 'ltr';
    document.title = nextLang === 'ar'
      ? 'بيوتي إيطالي فاكتوري ERP · نظام إدارة التصنيع الدوائي والتجميلي'
      : 'Beauty Italy Factory ERP · Phase 1 Controlled Core';
  };

  useEffect(() => {
    window.__ERP_LANG__ = lang;
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
    document.title = lang === 'ar'
      ? 'بيوتي إيطالي فاكتوري ERP · نظام إدارة التصنيع الدوائي والتجميلي'
      : 'Beauty Italy Factory ERP · Phase 1 Controlled Core';
  }, [lang]);

  const t = (key, vars) => translateFromDict(lang, key, vars);
  const L = (arText, enText) => (lang === 'ar' ? arText : enText);
  const notify = (msg) => { setToast(msg); setTimeout(() => setToast(''), 3800); };

  // Verify existing Sanctum session on startup
  useEffect(() => {
    const token = window.getAuthToken();
    if (!token) {
      setAuthChecking(false);
      return;
    }
    apiJson('/api/v1/auth/me')
      .then(({ ok, data }) => {
        if (ok && data?.user) {
          setUser(data.user);
          const landing = data.user?.capabilities?.landing || 'dashboard';
          setPage(landing);
        } else {
          window.setAuthToken('');
          setUser(null);
        }
      })
      .catch(() => {
        window.setAuthToken('');
        setUser(null);
      })
      .finally(() => setAuthChecking(false));
  }, []);

  // Listen for 401 token expiry anywhere in app
  useEffect(() => {
    const onUnauthorized = () => {
      setUser(null);
      setProfileOpen(false);
      notify(L('انتهت جلسة العمل، يرجى تسجيل الدخول مجدداً', 'Session expired, please sign in again'));
    };
    window.addEventListener('bif:unauthorized', onUnauthorized);
    return () => window.removeEventListener('bif:unauthorized', onUnauthorized);
  }, [lang]);

  // Handle keyboard shortcut Ctrl+K / Cmd+K
  useEffect(() => {
    if (!user) return;
    const handleKeyDown = (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setOmniboxOpen(prev => !prev);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [user]);

  const handleLoginSuccess = (loggedUser) => {
    setUser(loggedUser);
    const landing = loggedUser?.capabilities?.landing || 'dashboard';
    setPage(landing);
    notify(L(`مرحباً ${loggedUser.name}`, `Welcome, ${loggedUser.name}`));
  };

  const handleLogout = async () => {
    try {
      await apiJson('/api/v1/auth/logout', { method: 'POST' });
    } catch (e) {}
    window.setAuthToken('');
    setUser(null);
    setProfileOpen(false);
  };

  const handleChangePassword = async (e) => {
    e.preventDefault();
    const { ok, errorMsg } = await apiJson('/api/v1/auth/change-password', {
      method: 'POST',
      body: JSON.stringify(passForm),
    });
    if (!ok) { notify(errorMsg); return; }
    notify(L('تم تغيير كلمة المرور بنجاح', 'Password updated successfully'));
    setShowChangePass(false);
    setPassForm({ current_password: '', new_password: '', new_password_confirmation: '' });
  };

  if (authChecking) {
    return (
      <div className="login-shell">
        <div style={{ textAlign: 'center', color: '#f5f1ea' }}>
          <div className="brand-mark" style={{ width: 52, height: 52, fontSize: 26, margin: '0 auto 14px' }}>B</div>
          <div style={{ fontSize: 14, fontWeight: 700 }}>{L('جاري التحقق من الجلسة...', 'Verifying secure ERP session...')}</div>
        </div>
      </div>
    );
  }

  if (!user) {
    return (
      <LangContext.Provider value={{ lang, setLang, isAr, t, L }}>
        <LoginGate lang={lang} setLang={setLang} onLoginSuccess={handleLoginSuccess}/>
        {toast && <div className="toast"><span><Icon name="check" size={15}/></span>{toast}</div>}
      </LangContext.Provider>
    );
  }

  const allowedModules = user?.capabilities?.modules || ['dashboard'];
  const visibleNav = nav.filter(item => allowedModules.includes(item.id));
  const safeNavigate = (targetPage) => {
    if (!allowedModules.includes(targetPage)) {
      notify(L(`غير مصرح لدور (${trRole(user.role, lang)}) بفتح هذه الشاشة`, `Access restricted for role ${user.role}`));
      return;
    }
    setPage(targetPage);
    setMobileOpen(false);
  };

  const handleOmniboxSelect = (item) => {
    if (item.target && allowedModules.includes(item.target)) {
      setTargetEntityId(item.payload);
      setPage(item.target);
    } else {
      notify(L('غير مصرح لدورك بهذه الشاشة', 'Module restricted for your role'));
    }
  };

  const handleNavigateFromScanner = (targetPage, targetId) => {
    if (allowedModules.includes(targetPage)) {
      setTargetEntityId(targetId);
      setPage(targetPage);
    } else {
      notify(L('غير مصرح لدورك بهذه الشاشة', 'Module restricted for your role'));
    }
  };

  const content = {
    dashboard: <Dashboard user={user} navigate={safeNavigate} notify={notify} onOpenSearch={() => setOmniboxOpen(true)} onOpenScanner={() => setScannerOpen(true)}/>,
    inventory: <Inventory notify={notify} navigate={safeNavigate} initialLotNumber={page === 'inventory' ? targetEntityId : null}/>,
    procurement: <Procurement notify={notify} navigate={safeNavigate} initialTarget={page === 'procurement' ? targetEntityId : null}/>,
    formulation: (
      <Formulation
        activeCode={page === 'formulation' ? targetEntityId : 'FRM-SC-0042'}
        notify={notify}
        navigate={safeNavigate}
        onLaunchBatch={(batchNum) => {
          setTargetEntityId(batchNum);
          safeNavigate('dispensing');
        }}
        onOpenLot={(lotNum) => {
          setTargetEntityId(lotNum);
          safeNavigate('inventory');
        }}
      />
    ),
    dispensing: <Dispensing notify={notify} navigate={safeNavigate} initialBatchNumber={page === 'dispensing' ? targetEntityId : null} onOpenScanner={() => setScannerOpen(true)}/>,
    quality: <Quality notify={notify} navigate={safeNavigate}/>,
    vision_qc: <VisionQc notify={notify} navigate={safeNavigate} initialSampleNumber={page === 'vision_qc' ? targetEntityId : null}/>,
    trace: <Traceability notify={notify} navigate={safeNavigate} onOpenScanner={() => setScannerOpen(true)}/>,
    sales_ai: <SalesAi notify={notify}/>,
    rag_ai: <RagAssistant user={user} notify={notify}/>,
    admin: <AdminCenter user={user} notify={notify}/>,
  };

  return (
    <LangContext.Provider value={{ lang, setLang, isAr, t, L }}>
      <div className="app-shell">
        <div className={`sidebar-backdrop ${mobileOpen ? 'open' : ''}`} onClick={() => setMobileOpen(false)}/>

        <aside className={`sidebar ${collapsed ? 'collapsed' : ''} ${mobileOpen ? 'mobile-open' : ''}`}>
          <div className="brand">
            <div className="brand-mark">B</div>
            {!collapsed && <div><strong>{t('brand_name')}</strong><span>{t('brand_sub')}</span></div>}
            <button className="mobile-close" onClick={() => setMobileOpen(false)} aria-label="Close menu"><Icon name="close" size={16}/></button>
          </div>
          <div className="nav-section-label">
            {!collapsed ? (user.role === 'Admin' ? t('all_operations') : t('role_view', { role: trRole(user.role, lang) })) : '•••'}
          </div>
          <nav>
            {visibleNav.map(item => (
              <button key={item.id} className={`nav-item ${page === item.id ? 'active' : ''}`} onClick={() => safeNavigate(item.id)} title={t('nav_' + item.id)}>
                <Icon name={item.icon}/>
                {!collapsed && <span>{t('nav_' + item.id)}</span>}
              </button>
            ))}
          </nav>
          <div className="sidebar-spacer"/>
          {!collapsed && (
            <div className="compliance-card">
              <div className="compliance-icon"><Icon name="shield" size={16}/></div>
              <div><strong>{t('gmp_badge')}</strong><span>{L('توقيع إلكتروني مؤمّن', 'Sanctum RBAC Active')}</span></div>
              <Status type="approved">{t('live')}</Status>
            </div>
          )}
          <button className="collapse-button" onClick={() => setCollapsed(c => !c)}>
            <Icon name="chevron" size={15}/>
            {!collapsed && <span>{L('طي القائمة', 'Collapse')}</span>}
          </button>
        </aside>

        <div className="main-shell">
          <header className="topbar">
            <button className="menu-button" onClick={() => setMobileOpen(true)} aria-label="Open menu"><Icon name="menu" size={18}/></button>

            <div className="search" onClick={() => setOmniboxOpen(true)}>
              <Icon name="search" size={17}/>
              <input placeholder={t('search_placeholder')} readOnly/>
              <kbd>Ctrl K</kbd>
            </div>

            <button className="btn-qr-scan" onClick={() => setScannerOpen(true)}>
              <Icon name="qr" size={17}/>
              <span>{t('scan_qr_btn')}</span>
            </button>

            <div className="topbar-right">
              <button
                className="lang-toggle"
                onClick={() => {
                  const next = lang === 'ar' ? 'en' : 'ar';
                  setLang(next);
                  notify(next === 'ar' ? 'تم التبديل إلى اللغة العربية' : 'Switched to English');
                }}
              >
                <Icon name="globe" size={15}/>
                <span>{t('lang_label')}</span>
              </button>

              <div className="warehouse"><span className="warehouse-dot"/><span>{t('plant_name')}</span></div>

              <div className="role-switcher">
                <button className="user-profile" onClick={() => setProfileOpen(o => !o)}>
                  <div className="avatar">{user.initials || 'BF'}</div>
                  <div>
                    <strong>{user.name}</strong>
                    <span><b>{trRole(user.role, lang)}</b></span>
                  </div>
                </button>
                {profileOpen && (
                  <div className="role-menu" style={{ width: 280 }}>
                    <div className="role-menu-head">
                      <span>{user.department || 'BEAUTY ITALY FACTORY'}</span>
                      <strong style={{ fontSize: 13, color: 'var(--noir-950)', marginTop: 2 }}>{user.name}</strong>
                      <small style={{ color: 'var(--stone-500)', fontSize: 11 }}>{user.email}</small>
                    </div>
                    <button onClick={() => { setProfileOpen(false); setShowChangePass(true); }}>
                      <span className="role-avatar"><Icon name="lock" size={14}/></span>
                      <span><strong>{L('تغيير كلمة المرور', 'Change Password')}</strong><small>{L('تأمين حسابك الشخصي', 'Update your credentials')}</small></span>
                    </button>
                    <button onClick={handleLogout} style={{ color: 'var(--rose-dark)' }}>
                      <span className="role-avatar" style={{ background: 'var(--rose-light)', color: 'var(--rose-dark)' }}><Icon name="logout" size={14}/></span>
                      <span><strong>{t('logout')}</strong><small>{L('إنهاء الجلسة الحالية بأمان', 'Revoke current session token')}</small></span>
                    </button>
                  </div>
                )}
              </div>
            </div>
          </header>

          <main>{content[page] || content[allowedModules[0]]}</main>
        </div>

        {/* Mobile Bottom Navigation Dock (<= 768px) */}
        <div className="mobile-bottom-nav" role="navigation" aria-label="Mobile Navigation">
          {visibleNav.slice(0, 4).map(item => {
            const shortLabel = t('nav_' + item.id).replace(/^[٠-٩0-9]+\.\s*/, '').split(' ')[0];
            return (
              <button
                key={item.id}
                type="button"
                className={`mobile-dock-btn ${page === item.id ? 'active' : ''}`}
                onClick={() => safeNavigate(item.id)}
              >
                <Icon name={item.icon} size={18}/>
                <span>{shortLabel}</span>
              </button>
            );
          })}
          <button
            type="button"
            className={`mobile-dock-btn ${mobileOpen ? 'active' : ''}`}
            onClick={() => setMobileOpen(o => !o)}
          >
            <Icon name="menu" size={18}/>
            <span>{L('المزيد', 'Menu')}</span>
          </button>
        </div>

        <OmniboxModal
          isOpen={omniboxOpen}
          onClose={() => setOmniboxOpen(false)}
          onSelectResult={handleOmniboxSelect}
        />

        <QRScannerModal
          isOpen={scannerOpen}
          onClose={() => setScannerOpen(false)}
          onNavigateEntity={handleNavigateFromScanner}
        />

        {showChangePass && (
          <div className="modal-backdrop" onClick={() => setShowChangePass(false)}>
            <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 420 }}>
              <div className="modal-head">
                <h3>{L('تغيير كلمة المرور', 'Change Password')}</h3>
                <button type="button" onClick={() => setShowChangePass(false)}>✕</button>
              </div>
              <form onSubmit={handleChangePassword} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
                <label>{L('كلمة المرور الحالية', 'Current Password')}
                  <input type="password" required value={passForm.current_password} onChange={e => setPassForm({ ...passForm, current_password: e.target.value })}/>
                </label>
                <label>{L('كلمة المرور الجديدة (8 أحرف فأكثر)', 'New Password (min 8 chars)')}
                  <input type="password" minLength="8" required value={passForm.new_password} onChange={e => setPassForm({ ...passForm, new_password: e.target.value })}/>
                </label>
                <label>{L('تأكيد كلمة المرور الجديدة', 'Confirm New Password')}
                  <input type="password" minLength="8" required value={passForm.new_password_confirmation} onChange={e => setPassForm({ ...passForm, new_password_confirmation: e.target.value })}/>
                </label>
                <button type="submit" className="btn-primary">{L('تحديث كلمة المرور ✓', 'Update Password ✓')}</button>
              </form>
            </div>
          </div>
        )}

        {toast && <div className="toast"><span><Icon name="check" size={15}/></span>{toast}</div>}
      </div>
    </LangContext.Provider>
  );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App />);
@endverbatim
