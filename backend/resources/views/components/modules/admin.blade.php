@verbatim
// Admin & Compliance Center (21 CFR Part 11 Immutable Audit Trail + RBAC User Management)
function AdminCenter({ user, notify }) {
  const { L } = useLang();
  const isAdmin = user?.role === 'Admin';
  const [tab, setTab] = useState('audit');
  const [logs, setLogs] = useState([]);
  const [users, setUsers] = useState([]);
  const [rolesList, setRolesList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [entityFilter, setEntityFilter] = useState('');
  const [showNewUser, setShowNewUser] = useState(false);
  const [userForm, setUserForm] = useState({ name: '', email: '', password: '', role: 'Shopfloor Operator', title: '', department: 'Production' });

  const loadAudit = async () => {
    setLoading(true);
    try {
      const qs = new URLSearchParams();
      if (search.trim()) qs.set('q', search.trim());
      if (entityFilter) qs.set('entity_type', entityFilter);
      const { ok, data } = await apiJson(`/api/v1/admin/audit-logs?${qs.toString()}`);
      if (ok) setLogs(data.data || []);
    } catch (e) {}
    setLoading(false);
  };

  const loadUsers = async () => {
    if (!isAdmin) return;
    try {
      const { ok, data } = await apiJson('/api/v1/admin/users');
      if (ok) {
        setUsers(data.users || []);
        setRolesList(data.roles || []);
      }
    } catch (e) {}
  };

  useEffect(() => { loadAudit(); }, [entityFilter]);
  useEffect(() => { if (isAdmin) loadUsers(); }, [isAdmin]);

  const handleCreateUser = async (e) => {
    e.preventDefault();
    const { ok, errorMsg } = await apiJson('/api/v1/admin/users', {
      method: 'POST',
      body: JSON.stringify(userForm),
    });
    if (!ok) { notify(errorMsg); return; }
    notify(L('تم إنشاء حساب الموظف بنجاح', 'Factory user account created'));
    setShowNewUser(false);
    setUserForm({ name: '', email: '', password: '', role: 'Shopfloor Operator', title: '', department: 'Production' });
    loadUsers();
    loadAudit();
  };

  const toggleUserActive = async (target) => {
    const { ok, errorMsg } = await apiJson(`/api/v1/admin/users/${target.id}`, {
      method: 'PUT',
      body: JSON.stringify({ is_active: !target.is_active }),
    });
    if (!ok) { notify(errorMsg); return; }
    notify(L('تم تحديث حالة الحساب', 'Account status updated'));
    loadUsers();
    loadAudit();
  };

  const changeUserRole = async (target, nextRole) => {
    const { ok, errorMsg } = await apiJson(`/api/v1/admin/users/${target.id}`, {
      method: 'PUT',
      body: JSON.stringify({ role: nextRole }),
    });
    if (!ok) { notify(errorMsg); return; }
    notify(L(`تم تغيير صلاحية ${target.name} إلى ${nextRole}`, `Updated ${target.name} role to ${nextRole}`));
    loadUsers();
    loadAudit();
  };

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('الحوكمة والامتثال · 21 CFR PART 11', 'COMPLIANCE & RBAC ADMINISTRATION')}</span>
          <h1>{L('إدارة الصلاحيات وسجل التدقيق', 'Security, Users & Audit Trail')}</h1>
          <p>{L('مراقبة كل العمليات الحساسة في المصنع وإدارة حسابات وصلاحيات الأقسام.', 'Immutable audit trail of all GMP operations and role-based user access control.')}</p>
        </div>
        <div className="head-actions">
          <button className={`btn-ghost ${tab === 'audit' ? 'active' : ''}`} onClick={() => setTab('audit')}>
            {L('سجل التدقيق (Audit Trail)', 'Audit Trail')} ({logs.length})
          </button>
          {isAdmin && (
            <button className={`btn-ghost ${tab === 'users' ? 'active' : ''}`} onClick={() => setTab('users')}>
              {L('المستخدمون والصلاحيات', 'Users & Roles')} ({users.length})
            </button>
          )}
          {isAdmin && tab === 'users' && (
            <button className="btn-primary" onClick={() => setShowNewUser(true)}>+ {L('مستخدم جديد', 'Add User')}</button>
          )}
        </div>
      </div>

      {tab === 'audit' ? (
        <div className="card card-pad">
          <div className="filter-toolbar">
            <div className="filter-pills">
              {[
                ['', L('كل السجلات', 'All Entities')],
                ['lot', L('المخزون واللوتات', 'Lots')],
                ['production_batch', L('التشغيلات والجودة', 'Batches & QA')],
                ['formulation', L('التركيبات', 'Formulas')],
                ['purchase_invoice', L('المشتريات', 'Invoices')],
                ['sales_order', L('المبيعات', 'Sales')],
                ['user', L('المستخدمين والدخول', 'Auth & Users')],
              ].map(([k, lbl]) => (
                <button key={k} className={`btn-ghost ${entityFilter === k ? 'active' : ''}`} onClick={() => setEntityFilter(k)}>{lbl}</button>
              ))}
            </div>
            <div style={{ display: 'flex', gap: 6 }}>
              <input
                className="erp-input"
                placeholder={L('بحث بالاسم أو الكود أو الوصف...', 'Search actor, entity, summary...')}
                value={search}
                onChange={e => setSearch(e.target.value)}
                onKeyDown={e => e.key === 'Enter' && loadAudit()}
                style={{ minWidth: 220 }}
              />
              <button className="btn-primary" onClick={loadAudit}>{L('تحديث', 'Filter')}</button>
            </div>
          </div>

          {loading ? <Loader text={L('جاري تحميل سجل التدقيق...', 'Loading audit logs...')}/> : (
            <div className="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>{L('الوقت', 'Timestamp')}</th>
                    <th>{L('المستخدم', 'Actor')}</th>
                    <th>{L('الدور', 'Role')}</th>
                    <th>{L('الإجراء', 'Action')}</th>
                    <th>{L('الكيان', 'Entity')}</th>
                    <th>{L('التفاصيل', 'Summary')}</th>
                  </tr>
                </thead>
                <tbody>
                  {logs.length === 0 ? (
                    <tr><td colSpan="6" style={{ textAlign: 'center', color: 'var(--stone-400)', padding: 24 }}>{L('لا توجد سجلات مطابقة', 'No audit logs found')}</td></tr>
                  ) : logs.map(l => (
                    <tr key={l.id}>
                      <td style={{ whiteSpace: 'nowrap', fontSize: 11.5, color: 'var(--stone-500)' }}>{l.created_at}</td>
                      <td><strong>{l.user_name}</strong></td>
                      <td><span className="badge badge-neutral">{l.user_role}</span></td>
                      <td><code>{l.action}</code></td>
                      <td><strong>{l.entity_type}</strong> · <code>{l.entity_id}</code></td>
                      <td>{l.summary}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      ) : (
        <div className="card card-pad">
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('الموظف', 'User')}</th>
                  <th>{L('البريد', 'Email')}</th>
                  <th>{L('القسم', 'Department')}</th>
                  <th>{L('الدور الوظيفي (RBAC)', 'Role')}</th>
                  <th>{L('آخر دخول', 'Last Login')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                  <th>{L('إجراء', 'Actions')}</th>
                </tr>
              </thead>
              <tbody>
                {users.map(u => (
                  <tr key={u.id}>
                    <td>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 9 }}>
                        <span className="avatar" style={{ width: 30, height: 30, fontSize: 10 }}>{u.initials}</span>
                        <div>
                          <strong>{u.name}</strong>
                          <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{u.title}</div>
                        </div>
                      </div>
                    </td>
                    <td><code>{u.email}</code></td>
                    <td>{u.department || '-'}</td>
                    <td>
                      <select
                        className="erp-select"
                        value={u.role}
                        disabled={u.id === user?.id}
                        onChange={e => changeUserRole(u, e.target.value)}
                        style={{ padding: '4px 8px', fontSize: 12 }}
                      >
                        {rolesList.map(r => <option key={r} value={r}>{r}</option>)}
                      </select>
                    </td>
                    <td style={{ fontSize: 11.5, color: 'var(--stone-500)' }}>{u.last_login_at ? u.last_login_at.slice(0, 16).replace('T', ' ') : '-'}</td>
                    <td><Status type={u.is_active ? 'approved' : 'danger'}>{u.is_active ? L('نشط', 'Active') : L('موقوف', 'Disabled')}</Status></td>
                    <td>
                      {u.id !== user?.id && (
                        <button
                          className={u.is_active ? 'btn-danger-outline' : 'btn-primary'}
                          style={{ height: 30, padding: '0 10px', fontSize: 11 }}
                          onClick={() => toggleUserActive(u)}
                        >
                          {u.is_active ? L('إيقاف الحساب', 'Deactivate') : L('تفعيل', 'Activate')}
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {showNewUser && (
        <div className="modal-backdrop" onClick={() => setShowNewUser(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 480 }}>
            <div className="modal-head">
              <h3>{L('إضافة حساب موظف جديد', 'Create Factory User')}</h3>
              <button type="button" onClick={() => setShowNewUser(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateUser} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <label>{L('الاسم الكامل', 'Full Name')}
                <input required value={userForm.name} onChange={e => setUserForm({ ...userForm, name: e.target.value })}/>
              </label>
              <label>{L('البريد الإلكتروني', 'Email')}
                <input type="email" required value={userForm.email} onChange={e => setUserForm({ ...userForm, email: e.target.value })}/>
              </label>
              <label>{L('كلمة المرور (8 أحرف على الأقل)', 'Password (min 8 chars)')}
                <input type="password" minLength="8" required value={userForm.password} onChange={e => setUserForm({ ...userForm, password: e.target.value })}/>
              </label>
              <div className="form-row-2">
                <label>{L('الدور الوظيفي', 'Role')}
                  <select value={userForm.role} onChange={e => setUserForm({ ...userForm, role: e.target.value })}>
                    {rolesList.map(r => <option key={r} value={r}>{r}</option>)}
                  </select>
                </label>
                <label>{L('القسم', 'Department')}
                  <input value={userForm.department} onChange={e => setUserForm({ ...userForm, department: e.target.value })}/>
                </label>
              </div>
              <label>{L('المسمى الوظيفي', 'Job Title')}
                <input value={userForm.title} onChange={e => setUserForm({ ...userForm, title: e.target.value })}/>
              </label>
              <button type="submit" className="btn-primary">{L('إنشاء الحساب ✓', 'Create User ✓')}</button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
