@verbatim
// Stage 0: Executive Cycle Command Center (Live DB KPIs, Real Alerts, Production Lines & Demand)
function Dashboard({ user, navigate, notify, onOpenSearch, onOpenScanner }) {
  const { L } = useLang();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);

  const load = () => {
    setLoading(true);
    fetch('/api/v1/dashboard')
      .then(r => r.json())
      .then(d => { setData(d); setLoading(false); })
      .catch(() => setLoading(false));
  };

  useEffect(() => { load(); }, []);

  if (loading || !data) return <Loader text={L('جاري تحميل مركز القيادة...', 'Loading command center...')}/>;

  const cs = data.cycleStats || {};
  const val = data.valuationBreakdown || {};
  const lines = data.lines || [];
  const attention = data.attention || [];
  const demand = data.demandRanking || [];
  const topProduct = demand[0] || null;
  const leastProduct = demand.length > 1 ? demand[demand.length - 1] : null;

  const allowed = user?.capabilities?.modules || ['dashboard'];
  const canOpen = (id) => allowed.includes(id);

  const stageCards = [
    { id: 'procurement', num: 1, title: L('فواتير مفتوحة', 'Open POs'), val: cs.openInvoices ?? 0, sub: L(`${cs.activeSuppliers ?? 0} مورد معتمد`, `${cs.activeSuppliers ?? 0} active vendors`), tone: 'blue' },
    { id: 'inventory', num: 2, title: L('حجر صحي (QC)', 'In Quarantine'), val: cs.quarantineLots ?? 0, sub: L(`${cs.expiring60 ?? 0} تنبيه صلاحية FEFO`, `${cs.expiring60 ?? 0} FEFO alerts <60d`), tone: 'amber' },
    { id: 'formulation', num: 3, title: L('خامات معتمدة', 'Approved Lots'), val: cs.approvedLots ?? 0, sub: L(`${cs.itemsCount ?? 0} صنف في الدليل`, `${cs.itemsCount ?? 0} master items`), tone: 'green' },
    { id: 'dispensing', num: 4, title: L('تشغيلات نشطة', 'Active Batches'), val: cs.activeBatches ?? 0, sub: L('على خطوط الوزن eBMR', 'On dispensing floor'), tone: 'indigo' },
    { id: 'quality', num: 5, title: L('بانتظار الجودة QA', 'Pending QA'), val: cs.pendingQA ?? 0, sub: L('عينات تنتظر الإفراج', 'Samples awaiting sign'), tone: 'purple' },
    { id: 'trace', num: 6, title: L('مخزون المنتج التام', 'Finished Stock'), val: `${Number(cs.finishedGoodsKg ?? 0).toLocaleString()}`, sub: L(`${cs.pendingOrders ?? 0} طلبات بيع معلقة`, `${cs.pendingOrders ?? 0} pending orders`), tone: 'green' },
  ];

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('مركز القيادة التنفيذي · ISO 22716 GMP', 'EXECUTIVE OPERATIONS COMMAND CENTER')}</span>
          <h1>{L('نظرة عامة على دورة المصنع', 'Factory Cycle Overview')}</h1>
          <p>{L('كل مرحلة تسلم المرحلة التالية بتدقيق كامل — اضغط على أي بطاقة للانتقال المباشر.', 'Each controlled stage hands off to the next with full GMP traceability.')}</p>
        </div>
        <div className="head-actions">
          <div className="live-pill"><span/> {L('بيانات حية', 'Live DB')}</div>
          <button className="btn-ghost" onClick={onOpenSearch}><Icon name="search" size={14}/>{L('بحث سريع', 'Search')}</button>
          <button className="btn-ghost" onClick={onOpenScanner}><Icon name="qr" size={14}/>{L('مسح QR', 'Scan QR')}</button>
          {canOpen('formulation') && (
            <button className="btn-primary" onClick={() => navigate('formulation')}><Icon name="flask" size={14}/>{L('بدء تشغيلة إنتاج', 'Launch Batch')}</button>
          )}
        </div>
      </div>

      <CycleBar currentPage="dashboard" navigate={(id) => canOpen(id) ? navigate(id) : notify(L('غير مصرح لهذا الدور بفتح هذه المرحلة', 'Module restricted for your role'))}/>

      {/* 6 Stage Luxury KPI Cards */}
      <div className="kpi-strip-6">
        {stageCards.map(c => (
          <button
            key={c.id}
            className={`kpi-stage-card tone-${c.tone}`}
            onClick={() => canOpen(c.id) ? navigate(c.id) : notify(L('غير مصرح لدورك بهذه الشاشة', 'Restricted for your role'))}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <span className="kpi-stage-num">{L(`المرحلة ${c.num}`, `STAGE ${c.num}`)}</span>
              <span style={{ fontSize: 12, color: 'var(--stone-400)' }}>→</span>
            </div>
            <div className="kpi-stage-val">{c.val}</div>
            <div className="kpi-stage-title">{c.title}</div>
            <div className="kpi-stage-sub">{c.sub}</div>
          </button>
        ))}
      </div>

      {/* Main Split: Active Production Lines + Live Attention Alerts */}
      <div className="erp-grid-2" style={{ marginBottom: 16 }}>
        <div className="card card-pad">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 14 }}>
            <div>
              <h3 style={{ fontSize: 15, fontWeight: 800, color: 'var(--noir-950)' }}>{L('حالة تشغيلات الإنتاج (MES)', 'Production Batches (MES)')}</h3>
              <span style={{ fontSize: 12, color: 'var(--stone-500)' }}>{L('تقدم خطوات الوزن والصرف الفعلي على الخطوط', 'Live eBMR dispensing progress across plant lines')}</span>
            </div>
            {canOpen('dispensing') && (
              <button className="btn-ghost" onClick={() => navigate('dispensing')}>{L('شاشة الوزن', 'Dispensing')}</button>
            )}
          </div>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('الخط / التشغيلة', 'Line / Batch')}</th>
                  <th>{L('المنتج', 'Product')}</th>
                  <th>{L('التقدم', 'Progress')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                </tr>
              </thead>
              <tbody>
                {lines.length === 0 ? (
                  <tr><td colSpan="4" style={{ textAlign: 'center', color: 'var(--stone-400)', padding: 20 }}>{L('لا توجد تشغيلات حالياً', 'No active batches')}</td></tr>
                ) : lines.slice(0, 6).map(l => (
                  <tr
                    key={l.batch}
                    style={{ cursor: 'pointer' }}
                    onClick={() => {
                      const target = l.status === 'Completed' ? 'quality' : 'dispensing';
                      if (canOpen(target)) navigate(target);
                    }}
                  >
                    <td>
                      <span className="badge" style={{ marginInlineEnd: 6 }}>{l.line}</span>
                      <strong style={{ color: 'var(--noir-900)' }}>{l.batch}</strong>
                    </td>
                    <td>{l.product}</td>
                    <td style={{ minWidth: 130 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                        <div style={{ flex: 1, height: 7, background: 'var(--stone-150)', borderRadius: 4, overflow: 'hidden' }}>
                          <div style={{ width: `${l.progress}%`, height: '100%', background: l.progress >= 100 ? 'var(--emerald)' : 'var(--gold)' }}/>
                        </div>
                        <span style={{ fontSize: 11, fontWeight: 800, fontVariantNumeric: 'tabular-nums' }}>{l.progress}%</span>
                      </div>
                    </td>
                    <td><Status type={l.tone}>{l.status}</Status></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        {/* Live DB Attention Feed */}
        <div className="card" style={{ overflow: 'hidden' }}>
          <div className="section-heading">
            <div>
              <h2>{L('تنبيهات تتطلب إجراء (حية)', 'Needs Attention (Live)')}</h2>
              <p>{L('مرتبة حسب الأولوية من قاعدة البيانات', 'Prioritized live operational alerts')}</p>
            </div>
            <span className="count-badge">{attention.length}</span>
          </div>
          {attention.length === 0 ? (
            <div style={{ padding: 28, textAlign: 'center', color: 'var(--emerald-dark)', fontSize: 13, fontWeight: 600 }}>
              ✓ {L('جميع العمليات مستقرة ولا توجد تنبيهات معلقة', 'All GMP controls nominal — zero pending alerts')}
            </div>
          ) : attention.map((a, idx) => (
            <button
              key={`${a.code}-${idx}`}
              className="attention-item"
              onClick={() => {
                if (a.target && canOpen(a.target)) navigate(a.target);
                else notify(L('غير مصرح لدورك بهذه الشاشة', 'Restricted for your role'));
              }}
            >
              <span className={`attention-mark ${a.tone}`}/>
              <span>
                <strong>{a.title}</strong>
                <small>{a.code} · {a.due}</small>
              </span>
              <span className="badge badge-neutral">{a.priority}</span>
            </button>
          ))}
        </div>
      </div>

      {/* Bottom Split: Inventory Valuation Breakdown + Product Demand Ranking */}
      <div className="erp-grid-equal">
        <div className="card card-pad">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 12 }}>
            <div>
              <h3 style={{ fontSize: 15, fontWeight: 800 }}>{L('تقييم أصول المخزون الحالي', 'Live Inventory Valuation')}</h3>
              <span style={{ fontSize: 12, color: 'var(--stone-500)' }}>{L('محسوب مباشرة من أرصدة اللوتات وتكلفة الوحدة', 'Calculated from live lot balances & unit cost')}</span>
            </div>
            <strong style={{ fontSize: 19, color: 'var(--gold-dark)', fontVariantNumeric: 'tabular-nums' }}>€{Number(val.total || 0).toLocaleString()}</strong>
          </div>
          <div className="valuation-grid-3">
            <div style={{ padding: '10px 12px', borderRadius: 9, background: 'var(--sapphire-light)', border: '1px solid #c9dced' }}>
              <div style={{ fontSize: 11, color: 'var(--sapphire)', fontWeight: 700 }}>{L('مواد خام', 'Raw Materials')}</div>
              <div style={{ fontSize: 16, fontWeight: 800, marginTop: 3 }}>€{Number(val.raw_materials || 0).toLocaleString()}</div>
            </div>
            <div style={{ padding: '10px 12px', borderRadius: 9, background: 'var(--gold-light)', border: '1px solid var(--gold-border)' }}>
              <div style={{ fontSize: 11, color: 'var(--gold-dark)', fontWeight: 700 }}>{L('تعبئة وتغليف', 'Packaging')}</div>
              <div style={{ fontSize: 16, fontWeight: 800, marginTop: 3 }}>€{Number(val.packaging || 0).toLocaleString()}</div>
            </div>
            <div style={{ padding: '10px 12px', borderRadius: 9, background: 'var(--emerald-light)', border: '1px solid #bfe7d7' }}>
              <div style={{ fontSize: 11, color: 'var(--emerald-dark)', fontWeight: 700 }}>{L('منتج تام', 'Finished Goods')}</div>
              <div style={{ fontSize: 16, fontWeight: 800, marginTop: 3 }}>€{Number(val.finished_goods || 0).toLocaleString()}</div>
            </div>
          </div>
        </div>

        <div className="card card-pad">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 12 }}>
            <div>
              <h3 style={{ fontSize: 15, fontWeight: 800 }}>{L('مؤشر الطلب على المنتجات', 'Product Demand Ranking')}</h3>
              <span style={{ fontSize: 12, color: 'var(--stone-500)' }}>{L('بناءً على طلبات العملاء المسجلة', 'Based on recorded customer sales orders')}</span>
            </div>
            {canOpen('trace') && <button className="btn-ghost" onClick={() => navigate('trace')}>{L('المبيعات', 'Sales')}</button>}
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: leastProduct ? 'repeat(auto-fit, minmax(180px, 1fr))' : '1fr', gap: 10 }}>
            {topProduct && (
              <div style={{ padding: '10px 12px', borderRadius: 9, background: 'var(--emerald-light)', border: '1px solid #a7f3d0' }}>
                <div style={{ fontSize: 11, fontWeight: 700, color: 'var(--emerald-dark)' }}>🔥 {L('الأعلى طلباً', 'Highest Demand')}</div>
                <div style={{ fontSize: 13.5, fontWeight: 800, color: 'var(--noir-950)', marginTop: 3 }}>{topProduct.product_name}</div>
                <div style={{ fontSize: 11.5, color: 'var(--emerald-dark)' }}>{Number(topProduct.total_demanded).toLocaleString()} ({topProduct.order_count} {L('طلبات', 'orders')})</div>
              </div>
            )}
            {leastProduct && (
              <div style={{ padding: '10px 12px', borderRadius: 9, background: 'var(--amber-light)', border: '1px solid #fde68a' }}>
                <div style={{ fontSize: 11, fontWeight: 700, color: 'var(--amber-dark)' }}>📉 {L('الأقل طلباً', 'Lowest Demand')}</div>
                <div style={{ fontSize: 13.5, fontWeight: 800, color: 'var(--noir-950)', marginTop: 3 }}>{leastProduct.product_name}</div>
                <div style={{ fontSize: 11.5, color: 'var(--amber-dark)' }}>{Number(leastProduct.total_demanded).toLocaleString()} ({leastProduct.order_count} {L('طلبات', 'orders')})</div>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
@endverbatim
