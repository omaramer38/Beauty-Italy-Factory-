@verbatim
// Stage 3: Formulation & Pre-Production Material Check (Searchable Products Table + Beautiful Prep/Steps Modal)
function Formulation({ activeCode, notify, navigate, onLaunchBatch, onOpenLot }) {
  const { L } = useLang();
  const [code, setCode] = useState(activeCode || 'FRM-SC-0042');
  const [data, setData] = useState(null);
  const [avail, setAvail] = useState(null);
  const [targetSize, setTargetSize] = useState(1000);
  const [desiredUnits, setDesiredUnits] = useState('');
  const [lineCode, setLineCode] = useState('L01');
  const [loading, setLoading] = useState(true);
  const [modalLoading, setModalLoading] = useState(false);
  const [launching, setLaunching] = useState(false);

  const [search, setSearch] = useState('');
  const [catFilter, setCatFilter] = useState('all');
  const [page, setPage] = useState(1);
  const pageSize = 8;

  const [showDetailModal, setShowDetailModal] = useState(false);
  const [showShortageModal, setShowShortageModal] = useState(false);
  const [showNewFormulaModal, setShowNewFormulaModal] = useState(false);
  const [editingCode, setEditingCode] = useState(null);
  const [entryMode, setEntryMode] = useState('pct'); // 'pct' | 'kg'
  const [showAddLineModal, setShowAddLineModal] = useState(false);
  const [items, setItems] = useState([]);

  const [newFormula, setNewFormula] = useState({
    product_name: '',
    category: 'Skincare',
    target_batch_size: 100,
    standard_units: 100,
    qc_specs: [{ parameter_name: '', min_spec: '', max_spec: '' }],
    lines: [{ phase: 'Phase 1', item_id: '', percentage: 50, weight_kg: 50, target_temp: '', notes: '' }],
  });
  const [lineForm, setLineForm] = useState({ phase: 'Phase 1', item_id: '', percentage: 10, function: '', target_temp: '', notes: '' });

  const loadFormula = async (targetCode, openModal = false) => {
    if (openModal) setModalLoading(true);
    else if (!data) setLoading(true);
    try {
      const res = await fetch(`/api/v1/formulations/${encodeURIComponent(targetCode || code)}`).then(r => r.json());
      setData(res);
      const sz = Number(res.targetBatchSize || res.target_batch_size || 1000);
      setTargetSize(sz);
      setDesiredUnits(res.standardUnits ? String(res.standardUnits) : '');
      const fCode = res.code || targetCode || code;
      const av = await fetch(`/api/v1/formulations/${encodeURIComponent(fCode)}/availability?target_size=${sz}`).then(r => r.json());
      setAvail(av);
    } catch (e) {}
    setLoading(false);
    setModalLoading(false);
  };

  useEffect(() => { loadFormula(code); }, [code]);
  useEffect(() => {
    fetch('/api/v1/items').then(r => r.json()).then(res => setItems(res.items || res || [])).catch(() => {});
  }, []);
  useEffect(() => { setPage(1); }, [search, catFilter]);

  const openProductModal = (fCode) => {
    setCode(fCode);
    setShowDetailModal(true);
    loadFormula(fCode, true);
  };

  const recheckAvailability = async (newSize, explicitUnits = null) => {
    setTargetSize(newSize);
    const baseSz = Number(data?.targetBatchSize || 0);
    const stdU = Number(data?.standardUnits || 0);
    if (explicitUnits !== null) {
      setDesiredUnits(explicitUnits);
    } else if (stdU > 0 && baseSz > 0 && Number(newSize) > 0) {
      setDesiredUnits(String(Math.max(1, Math.round((Number(newSize) / baseSz) * stdU))));
    }
    if (!data?.code || Number(newSize) <= 0) return;
    const av = await fetch(`/api/v1/formulations/${encodeURIComponent(data.code)}/availability?target_size=${newSize}`).then(r => r.json());
    setAvail(av);
  };

  const handleScaleByUnits = (unitsVal) => {
    setDesiredUnits(unitsVal);
    const baseSz = Number(data?.targetBatchSize || 100);
    const stdU = Number(data?.standardUnits || 0);
    const u = Number(unitsVal);
    if (stdU > 0 && u > 0) {
      const scaledKg = Math.round(((u / stdU) * baseSz) * 1000) / 1000;
      recheckAvailability(scaledKg, String(unitsVal));
    }
  };

  const handleLaunchBatch = async () => {
    if (!data?.code) return;
    setLaunching(true);
    try {
      const { ok, data: json, errorMsg } = await apiJson(`/api/v1/formulations/${encodeURIComponent(data.code)}/create-batch`, {
        method: 'POST',
        body: JSON.stringify({
          target_size: Number(targetSize),
          target_units: Number(desiredUnits) > 0 ? Number(desiredUnits) : null,
          line_code: lineCode,
        }),
      });
      if (!ok) {
        if (json.shortages) {
          setAvail(prev => ({ ...(prev || {}), can_produce: false, shortages: json.shortages, materials: json.materials || prev?.materials }));
          setShowShortageModal(true);
        } else {
          notify(errorMsg || L('تعذر بدء التصنيع', 'Blocked'));
        }
        setLaunching(false);
        return;
      }
      notify(L(`تم إطلاق التشغيلة ${json.batch_number} بنجاح!`, `Batch ${json.batch_number} launched!`));
      setLaunching(false);
      setShowDetailModal(false);
      onLaunchBatch && onLaunchBatch(json.batch_number);
    } catch (e) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
      setLaunching(false);
    }
  };

  const handleCreateFormula = async (e) => {
    e.preventDefault();
    try {
      const validLines = (newFormula.lines || []).filter(l => l.item_id && Number(l.percentage) > 0).map(l => ({
        phase: l.phase || 'Phase 1',
        item_id: Number(l.item_id),
        percentage: Number(l.percentage),
        target_temp: l.target_temp || '',
        notes: l.notes || '',
      }));
      const autoInstructions = validLines.map((l, idx) => {
        const itemObj = items.find(it => String(it.id) === String(l.item_id));
        const name = itemObj ? itemObj.name : `#${l.item_id}`;
        const tempPart = l.target_temp ? ` (${l.target_temp})` : '';
        const notePart = l.notes ? ` — ${l.notes}` : '';
        return `${idx + 1}. [${l.phase}] ${name} (${l.percentage}%)${tempPart}${notePart}`;
      });
      const validSpecs = (newFormula.qc_specs || []).filter(s => (s.parameter_name || '').trim() !== '').map(s => ({
        parameter_name: s.parameter_name.trim(),
        min_spec: (s.min_spec || '').trim(),
        max_spec: (s.max_spec || '').trim(),
      }));
      const isEdit = Boolean(editingCode);
      const url = isEdit ? `/api/v1/formulations/${encodeURIComponent(editingCode)}` : '/api/v1/formulations';
      const { ok, data: json, errorMsg } = await apiJson(url, {
        method: isEdit ? 'PUT' : 'POST',
        body: JSON.stringify({
          product_name: newFormula.product_name,
          category: newFormula.category,
          target_batch_size: Number(newFormula.target_batch_size),
          standard_units: Number(newFormula.standard_units) > 0 ? Number(newFormula.standard_units) : null,
          qc_specs: validSpecs,
          lines: validLines,
          instructions: autoInstructions,
        }),
      });
      if (ok && json.code) {
        notify(isEdit ? L('تم تحديث التركيبة بنجاح', 'Formula updated') : L('تم إنشاء التركيبة وخطواتها بنجاح', 'Formula & steps created'));
        setShowNewFormulaModal(false);
        setEditingCode(null);
        setEntryMode('pct');
        setNewFormula({
          product_name: '',
          category: 'Skincare',
          target_batch_size: 100,
          standard_units: 100,
          qc_specs: [{ parameter_name: '', min_spec: '', max_spec: '' }],
          lines: [{ phase: 'Phase 1', item_id: '', percentage: 50, weight_kg: 50, target_temp: '', notes: '' }],
        });
        openProductModal(json.code);
      } else {
        notify(errorMsg || L('تعذر حفظ التركيبة', 'Failed'));
      }
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const handleAddLine = async (e) => {
    e.preventDefault();
    if (!data?.code) return;
    try {
      const { ok, errorMsg } = await apiJson(`/api/v1/formulations/${encodeURIComponent(data.code)}/lines`, {
        method: 'POST',
        body: JSON.stringify({
          ...lineForm,
          item_id: Number(lineForm.item_id),
          percentage: Number(lineForm.percentage),
        }),
      });
      if (!ok) { notify(errorMsg || L('تعذر إضافة المكون', 'Failed to add ingredient')); return; }
      notify(L('تم إضافة الخطوة للتركيبة بنجاح', 'Step added to formula'));
      setShowAddLineModal(false);
      setLineForm({ phase: 'Phase 1', item_id: '', percentage: 10, function: '', target_temp: '', notes: '' });
      loadFormula(data.code, true);
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  if (loading || !data?.code) return <Loader text={L('جاري تحميل التركيبات...', 'Loading formulas...')}/>;

  const formula = data;
  const allFormulas = data.allFormulations || [];
  const categories = ['all', ...Array.from(new Set(allFormulas.map(f => f.category || 'Cosmetics')))];

  const filteredFormulas = allFormulas.filter(f => {
    const name = (f.product_name || f.productName || '').toLowerCase();
    const fCode = (f.code || '').toLowerCase();
    const cat = f.category || 'Cosmetics';
    const matchSearch = !search || name.includes(search.toLowerCase()) || fCode.includes(search.toLowerCase());
    const matchCat = catFilter === 'all' || cat === catFilter;
    return matchSearch && matchCat;
  });

  const totalPages = Math.max(1, Math.ceil(filteredFormulas.length / pageSize));
  const safePage = Math.min(page, totalPages);
  const pagedFormulas = filteredFormulas.slice((safePage - 1) * pageSize, safePage * pageSize);

  const materials = avail?.materials || [];
  const shortages = avail?.shortages || [];
  const canProduce = avail?.can_produce;

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المرحلة ٣ من ٦', 'STAGE 3 OF 6')}</span>
          <h1>{L('التركيبات وخطوات التصنيع', 'Formulas & Production Readiness')}</h1>
          <p>{L('اضغط على أي منتج لعرض خطوات تحضيره، فحص رصيد خاماته، وإطلاق تشغيلة الإنتاج.', 'Click any product to view preparation steps, verify material stock, and launch a batch.')}</p>
        </div>
        <div className="head-actions">
          <button className="btn-primary" onClick={() => {
            setEditingCode(null);
            setEntryMode('pct');
            setNewFormula({
              product_name: '',
              category: 'Skincare',
              target_batch_size: 100,
              standard_units: 100,
              qc_specs: [{ parameter_name: '', min_spec: '', max_spec: '' }],
              lines: [{ phase: 'Phase 1', item_id: '', percentage: 50, weight_kg: 50, target_temp: '', notes: '' }],
            });
            setShowNewFormulaModal(true);
          }}>+ {L('تركيبة جديدة', 'New Formula')}</button>
        </div>
      </div>

      <CycleBar currentPage="formulation" navigate={navigate}/>

      {/* Searchable, Filterable Products Table */}
      <div className="card card-pad">
        <div className="filter-toolbar">
          <div className="filter-pills">
            {categories.map(c => (
              <button key={c} className={`btn-ghost ${catFilter === c ? 'active' : ''}`} onClick={() => setCatFilter(c)}>
                {c === 'all' ? L(`الكل (${allFormulas.length})`, `All (${allFormulas.length})`) : c}
              </button>
            ))}
          </div>
          <input
            className="erp-input"
            placeholder={L('بحث باسم المنتج أو الكود...', 'Search product name or code...')}
            value={search}
            onChange={e => setSearch(e.target.value)}
            style={{ minWidth: 240 }}
          />
        </div>

        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>{L('الكود', 'Code')}</th>
                <th>{L('اسم المنتج', 'Product Name')}</th>
                <th>{L('التصنيف', 'Category')}</th>
                <th>{L('الحجم القياسي', 'Standard Batch')}</th>
                <th>{L('الإصدار', 'Version')}</th>
                <th>{L('الحالة', 'Status')}</th>
                <th>{L('إجراء', 'Actions')}</th>
              </tr>
            </thead>
            <tbody>
              {pagedFormulas.length === 0 ? (
                <tr><td colSpan="7" style={{ textAlign: 'center', color: 'var(--slate-400)', padding: 24 }}>{L('لا توجد منتجات مطابقة للبحث', 'No matching products')}</td></tr>
              ) : pagedFormulas.map(f => (
                <tr key={f.code} style={{ cursor: 'pointer' }} onClick={() => openProductModal(f.code)}>
                  <td><strong>{f.code}</strong></td>
                  <td><strong>{f.product_name || f.productName}</strong></td>
                  <td>{f.category || 'Cosmetics'}</td>
                  <td>
                    {Number(f.target_batch_size || 1000).toLocaleString()} kg
                    {f.standard_units && <div style={{ fontSize: 11, color: 'var(--gold-dark)', fontWeight: 700 }}>{Number(f.standard_units).toLocaleString()} {L('قطعة', 'pcs')}</div>}
                  </td>
                  <td>{f.version || 'v1.0'}</td>
                  <td><Status type={f.status === 'Approved' ? 'approved' : 'warning'}>{f.status || 'Approved'}</Status></td>
                  <td onClick={e => e.stopPropagation()}>
                    <button className="btn-primary" style={{ padding: '5px 12px', fontSize: 12 }} onClick={() => openProductModal(f.code)}>
                      {L('عرض خطوات التحضير والتصنيع', 'View Steps & Manufacture')}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {totalPages > 1 && (
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginTop: 14, paddingTop: 12, borderTop: '1px solid var(--border)', fontSize: 12 }}>
            <span style={{ color: 'var(--slate-500)' }}>
              {L(`صفحة ${safePage} من ${totalPages} (${filteredFormulas.length} منتج)`, `Page ${safePage} of ${totalPages} (${filteredFormulas.length} products)`)}
            </span>
            <div style={{ display: 'flex', gap: 6 }}>
              <button className="btn-ghost" disabled={safePage <= 1} onClick={() => setPage(p => Math.max(1, p - 1))}>{L('← السابق', '← Prev')}</button>
              <button className="btn-ghost" disabled={safePage >= totalPages} onClick={() => setPage(p => Math.min(totalPages, p + 1))}>{L('التالي →', 'Next →')}</button>
            </div>
          </div>
        )}
      </div>

      {/* Product Prep Steps, Material Check & Launch Modal */}
      {showDetailModal && (
        <div className="modal-backdrop" onClick={() => setShowDetailModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 880 }}>
            <div className="modal-head">
              <div>
                <h3 style={{ margin: 0 }}>{formula.productName || formula.product_name} <small style={{ opacity: 0.65, fontSize: 12 }}>({formula.code})</small></h3>
              </div>
              <button type="button" onClick={() => setShowDetailModal(false)}>✕</button>
            </div>

            <div className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
              {modalLoading ? (
                <Loader text={L('جاري تحميل خطوات التحضير وفحص المخزن...', 'Loading formula steps & checking stock...')}/>
              ) : (
                <>
                  {/* Batch Size, Scaling Multiplier, Units Yield & Launch Strip */}
                  {(() => {
                    const baseSz = Number(formula.targetBatchSize || 100);
                    const stdUnits = Number(formula.standardUnits || 0);
                    const mult = baseSz > 0 ? Math.round((Number(targetSize || 0) / baseSz) * 100) / 100 : 1;
                    return (
                  <div style={{ padding: '12px 14px', background: 'var(--stone-50, #f8fafc)', borderRadius: 10, border: '1px solid var(--border)', display: 'flex', flexDirection: 'column', gap: 10 }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
                        <span style={{ fontSize: 12, fontWeight: 700, color: 'var(--stone-600)' }}>
                          {L('مضاعفة التشغيلة:', 'Scale Batch:')}
                        </span>
                        {[
                          [0.5, L('×0.5 نصف', '×0.5')],
                          [1, L('×1 قياسي', '×1 Std')],
                          [2, L('×2 الضعف', '×2 Double')],
                          [3, L('×3', '×3')],
                          [5, L('×5', '×5')],
                        ].map(([m, lbl]) => {
                          const active = Math.abs(mult - m) < 0.01;
                          return (
                            <button
                              key={m}
                              type="button"
                              className={`btn-ghost ${active ? 'active' : ''}`}
                              style={{ padding: '4px 10px', height: 28, fontSize: 11.5 }}
                              onClick={() => recheckAvailability(Math.round(baseSz * m * 1000) / 1000)}
                            >
                              {lbl}
                            </button>
                          );
                        })}
                        <span className="badge" style={{ fontSize: 11 }}>
                          {L(`المعامل الحالي: ×${mult}`, `Factor: ×${mult}`)}
                        </span>
                      </div>
                      <span style={{ fontSize: 11.5, color: 'var(--stone-500)' }}>
                        {L(`القياسي: ${baseSz} كجم`, `Base: ${baseSz} kg`)}
                        {stdUnits > 0 ? ` · ${stdUnits} ${L('قطعة', 'pcs')}` : ''}
                      </span>
                    </div>

                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: 10 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 10, flexWrap: 'wrap' }}>
                        {stdUnits > 0 && (
                          <label style={{ fontSize: 12, display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                            {L('العدد المطلوب (قطعة):', 'Order Qty (pcs):')}
                            <input
                              type="number"
                              min="1"
                              value={desiredUnits}
                              onChange={e => handleScaleByUnits(e.target.value)}
                              style={{ width: 90, padding: '5px 8px', borderRadius: 6, border: '1px solid var(--gold-border)', fontWeight: 700 }}
                            />
                          </label>
                        )}
                        <label style={{ fontSize: 12, display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                          {L('وزن الخلطة (كجم):', 'Batch Weight (kg):')}
                          <input type="number" min="0.1" step="0.1" value={targetSize} onChange={e => recheckAvailability(e.target.value)} style={{ width: 90, padding: '5px 8px', borderRadius: 6, border: '1px solid var(--border)', fontWeight: 700 }}/>
                        </label>
                        <label style={{ fontSize: 12, display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                          {L('خط الإنتاج:', 'Line:')}
                          <select value={lineCode} onChange={e => setLineCode(e.target.value)} style={{ padding: '5px 10px', borderRadius: 6, border: '1px solid var(--border)', fontSize: 12 }}>
                            <option value="L01">{L('خط إنتاج ١ (L01)', 'Production Line 1 (L01)')}</option>
                            <option value="L02">{L('خط إنتاج ٢ (L02)', 'Production Line 2 (L02)')}</option>
                            <option value="L03">{L('خط إنتاج ٣ (L03)', 'Production Line 3 (L03)')}</option>
                          </select>
                        </label>
                      </div>

                      <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                        {formula.status !== 'Approved' ? (
                          <>
                            <Status type="warning">{formula.status}</Status>
                            <button
                              className="btn-primary"
                              onClick={async () => {
                                const { ok, errorMsg } = await apiJson(`/api/v1/formulations/${encodeURIComponent(formula.code)}/approve`, { method: 'POST' });
                                if (!ok) { notify(errorMsg); return; }
                                notify(L('تم اعتماد التركيبة للتصنيع ✓', 'Formula approved for production ✓'));
                                loadFormula(formula.code, true);
                              }}
                            >
                              ✓ {L('اعتماد التركيبة (QA)', 'QA Approve Formula')}
                            </button>
                          </>
                        ) : materials.length === 0 ? (
                          <>
                            <Status type="warning">{L('التركيبة بدون مكونات بعد', 'No ingredients yet')}</Status>
                            <button className="btn-primary" onClick={() => setShowAddLineModal(true)}>
                              + {L('إضافة مكونات للتركيبة', 'Add Ingredients')}
                            </button>
                          </>
                        ) : canProduce ? (
                          <>
                            <Status type="approved">{L('جاهز للتصنيع ✓', 'Ready ✓')}</Status>
                            <button className="btn-primary" disabled={launching} onClick={handleLaunchBatch}>
                              {launching ? L('جاري الإطلاق...', 'Launching...') : L('إطلاق تشغيلة إنتاج ←', 'Launch Batch →')}
                            </button>
                          </>
                        ) : (
                          <>
                            <Status type="danger">{L(`غير جاهز · نقص في ${shortages.length} خامة`, `Shortage (${shortages.length})`)}</Status>
                            <button className="btn-primary" style={{ background: 'var(--rose)', borderColor: 'var(--rose)' }} onClick={() => setShowShortageModal(true)}>
                              {L('عرض تفاصيل النقص', 'View Shortage Details')}
                            </button>
                          </>
                        )}
                      </div>
                    </div>
                  </div>
                    );
                  })()}

                  {/* Phases & Ingredients Table */}
                  <div>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8, flexWrap: 'wrap', gap: 8 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                        <strong style={{ fontSize: 14 }}>{L('المراحل والمكونات', 'Phases & Ingredients')} ({materials.length})</strong>
                        <span className="badge">{L('إجمالي النسب:', 'Total %:')} {formula.totalPercentage ?? materials.reduce((s, m) => s + Number(m.percentage || 0), 0)}%</span>
                      </div>
                      <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => {
                        const fLines = (formula.lines || []).map(l => ({
                          phase: l.phase || 'Phase 1',
                          item_id: String(l.item_id || ''),
                          percentage: Number(l.percentage || 0),
                          weight_kg: Number(l.scale_qty || Math.round(((Number(l.percentage || 0) / 100) * Number(formula.targetBatchSize || 100)) * 1000) / 1000),
                          target_temp: l.target_temp || '',
                          notes: l.notes || '',
                        }));
                        const fSpecs = (formula.qcSpecs && formula.qcSpecs.length > 0)
                          ? formula.qcSpecs
                          : [{ parameter_name: '', min_spec: '', max_spec: '' }];
                        setEditingCode(formula.code);
                        setEntryMode('pct');
                        setNewFormula({
                          product_name: formula.productName || formula.product_name || '',
                          category: formula.category || 'Skincare',
                          target_batch_size: Number(formula.targetBatchSize || 100),
                          standard_units: formula.standardUnits ? Number(formula.standardUnits) : '',
                          qc_specs: fSpecs,
                          lines: fLines.length > 0 ? fLines : [{ phase: 'Phase 1', item_id: '', percentage: 50, weight_kg: 50, target_temp: '', notes: '' }],
                        });
                        setShowDetailModal(false);
                        setShowNewFormulaModal(true);
                      }}>
                        ✎ {L('تعديل التركيبة', 'Edit Formula')}
                      </button>
                      <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => setShowAddLineModal(true)}>
                        + {L('إضافة خطوة / مكون', 'Add Step / Ingredient')}
                      </button>
                    </div>
                    <div className="table-wrap modal-table-desktop">
                      <table>
                        <thead>
                          <tr>
                            <th>#</th>
                            <th>{L('المرحلة', 'Phase')}</th>
                            <th>{L('المادة الخام', 'Ingredient')}</th>
                            <th>%</th>
                            <th>{L('المطلوب', 'Required')}</th>
                            <th>{L('المتاح', 'Available')}</th>
                            <th>{L('الحرارة وطريقة العمل', 'Temp & Method')}</th>
                            <th>{L('الحالة', 'Status')}</th>
                          </tr>
                        </thead>
                        <tbody>
                          {materials.map((m, idx) => {
                            const lineMeta = (formula.lines || []).find(l => l.item_code === m.item_code) || {};
                            return (
                            <tr key={`${m.item_code}-${idx}`} style={{ background: m.is_available ? 'transparent' : 'var(--rose-light)' }}>
                              <td><strong>{m.step}</strong></td>
                              <td>{m.phase}</td>
                              <td>
                                <strong>{m.item_name}</strong>
                                {m.best_lot && <div><button className="btn-ghost" style={{ padding: '1px 6px', fontSize: 10, height: 20, marginTop: 2 }} onClick={() => { setShowDetailModal(false); onOpenLot && onOpenLot(m.best_lot); }}>{m.best_lot}</button></div>}
                              </td>
                              <td>{m.percentage}%</td>
                              <td>
                                <strong>{m.required_qty} {m.unit}</strong>
                                {m.base_qty && Number(m.base_qty) !== Number(m.required_qty) && (
                                  <div style={{ fontSize: 10.5, color: 'var(--stone-500)' }}>{L('القياسي:', 'Std:')} {m.base_qty} {m.unit}</div>
                                )}
                              </td>
                              <td>{m.net_available} {m.unit}</td>
                              <td style={{ fontSize: 12, color: 'var(--stone-600)' }}>
                                {lineMeta.target_temp && <span className="badge" style={{ marginInlineEnd: 6 }}>{lineMeta.target_temp}</span>}
                                {lineMeta.notes || '-'}
                              </td>
                              <td>
                                {m.is_available
                                  ? <Status type="approved">{L('متوفر ✓', 'OK ✓')}</Status>
                                  : <Status type="danger">{L(`ناقص ${m.shortage_qty} ${m.unit}`, `Short ${m.shortage_qty}`)}</Status>}
                              </td>
                            </tr>
                            );
                          })}
                        </tbody>
                      </table>
                    </div>

                    <div className="modal-cards-mobile">
                      {materials.map((m, idx) => {
                        const lineMeta = (formula.lines || []).find(l => l.item_code === m.item_code) || {};
                        return (
                          <div key={`fm-${m.item_code}-${idx}`} className={`m-data-card ${m.is_available ? '' : 'danger'}`}>
                            <div className="m-data-head">
                              <div>
                                <div className="m-data-title">#{m.step} · {m.item_name}</div>
                                <div className="m-data-sub">{m.phase} {lineMeta.target_temp ? `· ${lineMeta.target_temp}` : ''}</div>
                              </div>
                              {m.is_available
                                ? <Status type="approved">{L('متوفر ✓', 'OK ✓')}</Status>
                                : <Status type="danger">{L(`ناقص ${m.shortage_qty} ${m.unit}`, `Short ${m.shortage_qty}`)}</Status>}
                            </div>
                            <div className="m-data-grid">
                              <div className="m-data-cell">
                                <span>%</span>
                                <strong>{m.percentage}%</strong>
                              </div>
                              <div className="m-data-cell">
                                <span>{L('المطلوب', 'Required')}</span>
                                <strong>{m.required_qty} {m.unit}</strong>
                              </div>
                              <div className="m-data-cell">
                                <span>{L('المتاح', 'Available')}</span>
                                <strong>{m.net_available} {m.unit}</strong>
                              </div>
                            </div>
                            {(lineMeta.notes || m.best_lot) && (
                              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 6, fontSize: 11.5, color: 'var(--stone-600)' }}>
                                <span>{lineMeta.notes || ''}</span>
                                {m.best_lot && <button className="btn-ghost" style={{ padding: '2px 8px', fontSize: 10.5, height: 24 }} onClick={() => { setShowDetailModal(false); onOpenLot && onOpenLot(m.best_lot); }}>{m.best_lot}</button>}
                              </div>
                            )}
                          </div>
                        );
                      })}
                    </div>
                  </div>

                  {/* Manufacturing Method Summary & Custom QC Specs */}
                  <div style={{ padding: '12px 14px', background: 'var(--stone-50, #f8fafc)', borderRadius: 10, border: '1px solid var(--border)', fontSize: 12 }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8, marginBottom: 8 }}>
                      <strong>{L('خطوات التحضير ومعايير الجودة:', 'Preparation Steps & QC Specs:')}</strong>
                      {(formula.qcSpecs || []).length > 0 && (
                        <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                          {formula.qcSpecs.map((sp, i) => (
                            <span key={i} className="badge">{sp.parameter_name}: {sp.min_spec}{sp.max_spec ? ` - ${sp.max_spec}` : ''}</span>
                          ))}
                        </div>
                      )}
                    </div>
                    <ol style={{ margin: 0, paddingInlineStart: 18, display: 'flex', flexDirection: 'column', gap: 4, lineHeight: 1.6 }}>
                      {(formula.instructions || []).length === 0 ? (
                        <li style={{ color: 'var(--slate-400)' }}>{L('لا توجد خطوات مسجلة', 'No steps recorded')}</li>
                      ) : (formula.instructions || []).map((step, i) => (
                        <li key={i}>
                          {typeof step === 'object' && step !== null
                            ? `${step.phase ? `[${step.phase}] ` : ''}${step.temp ? `(${step.temp}) ` : ''}${step.text || JSON.stringify(step)}`
                            : step}
                        </li>
                      ))}
                    </ol>
                  </div>
                </>
              )}
            </div>
          </div>
        </div>
      )}

      {/* Shortage Details Modal */}
      {showShortageModal && (
        <div className="modal-backdrop" onClick={() => setShowShortageModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 560 }}>
            <div className="modal-head">
              <h3>⚠ {L('لماذا لا يمكن تصنيع هذا المنتج؟', 'Cannot Manufacture Product')}</h3>
              <button type="button" onClick={() => setShowShortageModal(false)}>✕</button>
            </div>
            <div className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <p style={{ fontSize: 13, color: 'var(--stone-600)', margin: 0 }}>
                {L(`المنتج "${formula.productName || formula.product_name}" بوزن ${targetSize} كجم غير قابل للتصنيع حالياً بسبب نقص الخامات التالية (منعاً للهدر):`, `Cannot start "${formula.productName || formula.product_name}" (${targetSize} kg) due to shortages:`)}
              </p>
              <div className="table-wrap modal-table-desktop">
                <table>
                  <thead>
                    <tr>
                      <th>{L('الخامة الناقصة', 'Missing Material')}</th>
                      <th>{L('المطلوب', 'Required')}</th>
                      <th>{L('المتاح', 'Available')}</th>
                      <th>{L('العجز', 'Shortage')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {shortages.map(s => (
                      <tr key={s.item_code}>
                        <td>
                          <strong>#{s.step} {s.item_name}</strong>
                          {s.quarantine_qty > 0 && <div style={{ fontSize: 11, color: 'var(--amber-dark)' }}>{L(`يوجد ${s.quarantine_qty} ${s.unit} في الحجر الصحي تحتاج اعتماد`, `${s.quarantine_qty} ${s.unit} in Quarantine`)}</div>}
                        </td>
                        <td>{s.required_qty} {s.unit}</td>
                        <td>{s.net_available} {s.unit}</td>
                        <td><strong style={{ color: 'var(--rose-dark)' }}>{s.shortage_qty} {s.unit}</strong></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <div className="modal-cards-mobile">
                {shortages.map(s => (
                  <div key={`sm-${s.item_code}`} className="m-data-card danger">
                    <div className="m-data-head">
                      <div>
                        <div className="m-data-title">#{s.step} {s.item_name}</div>
                        {s.quarantine_qty > 0 && <div className="m-data-sub" style={{ color: 'var(--amber-dark)' }}>{L(`يوجد ${s.quarantine_qty} ${s.unit} بالحجر الصحي`, `${s.quarantine_qty} ${s.unit} in Quarantine`)}</div>}
                      </div>
                    </div>
                    <div className="m-data-grid">
                      <div className="m-data-cell">
                        <span>{L('المطلوب', 'Required')}</span>
                        <strong>{s.required_qty} {s.unit}</strong>
                      </div>
                      <div className="m-data-cell">
                        <span>{L('المتاح', 'Available')}</span>
                        <strong>{s.net_available} {s.unit}</strong>
                      </div>
                      <div className="m-data-cell">
                        <span>{L('العجز', 'Shortage')}</span>
                        <strong style={{ color: 'var(--rose-dark)' }}>{s.shortage_qty} {s.unit}</strong>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
              <div className="m-data-actions" style={{ marginTop: 6 }}>
                <button className="btn-ghost" onClick={() => { setShowShortageModal(false); setShowDetailModal(false); navigate('inventory'); }}>{L('اعتماد من المخزون', 'Approve in Inventory')}</button>
                <button className="btn-primary" onClick={() => { setShowShortageModal(false); setShowDetailModal(false); navigate('procurement'); }}>{L('طلب شراء النواقص', 'Order in Procurement')}</button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Add Ingredient / Phase Modal */}
      {showAddLineModal && (
        <div className="modal-backdrop" onClick={() => setShowAddLineModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 480 }}>
            <div className="modal-head">
              <h3>{L('إضافة مكون للتركيبة', 'Add Ingredient to Formula')} — {formula.code}</h3>
              <button type="button" onClick={() => setShowAddLineModal(false)}>✕</button>
            </div>
            <form onSubmit={handleAddLine} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <label>{L('المادة / الصنف', 'Material / Item')}
                <select required value={lineForm.item_id} onChange={e => setLineForm({ ...lineForm, item_id: e.target.value })}>
                  <option value="">{L('اختر مادة من المخزون...', 'Select item...')}</option>
                  {items.map(it => <option key={it.id} value={it.id}>{it.name} ({it.code})</option>)}
                </select>
              </label>
              <div className="form-row-2">
                <label>{L('المرحلة / الخطوة (Phase)', 'Phase / Stage')}
                  <input list="phase-suggestions" required placeholder="Phase 1 / A / الخلط..." value={lineForm.phase} onChange={e => setLineForm({ ...lineForm, phase: e.target.value })}/>
                  <datalist id="phase-suggestions">
                    <option value="Phase 1"/>
                    <option value="Phase 2"/>
                    <option value="Phase 3"/>
                    <option value="A"/>
                    <option value="B"/>
                    <option value="C"/>
                  </datalist>
                </label>
                <label>{L('النسبة (%)', 'Percentage (%)')}
                  <input type="number" step="0.01" min="0.01" max="100" required value={lineForm.percentage} onChange={e => setLineForm({ ...lineForm, percentage: e.target.value })}/>
                </label>
              </div>
              <div className="form-row-2">
                <label style={{ fontSize: 11 }}>{L('الوظيفة (اختياري)', 'Function (optional)')}
                  <input list="func-suggestions" placeholder={L('مثلاً: مادة فعالة / زيت...', 'e.g. Active / Oil...')} value={lineForm.function} onChange={e => setLineForm({ ...lineForm, function: e.target.value })}/>
                  <datalist id="func-suggestions">
                    <option value="Base"/>
                    <option value="Active"/>
                    <option value="Solvent"/>
                    <option value="Emollient"/>
                    <option value="Preservative"/>
                    <option value="Fragrance"/>
                  </datalist>
                </label>
                <label>{L('الحرارة (اختياري)', 'Temp (optional)')}
                  <input placeholder={L('بدون تسخين أو 75°C', 'No heat or 75°C')} value={lineForm.target_temp} onChange={e => setLineForm({ ...lineForm, target_temp: e.target.value })}/>
                </label>
              </div>
              <label>{L('طريقة العمل / ملاحظات الخطوة', 'Step Method / Instructions')}
                <input placeholder={L('مثلاً: تقليب فقط بدون تسخين...', 'e.g. Stir without heating...')} value={lineForm.notes} onChange={e => setLineForm({ ...lineForm, notes: e.target.value })}/>
              </label>
              <button type="submit" className="btn-primary">{L('إضافة للتركيبة', 'Add to Formula')}</button>
            </form>
          </div>
        </div>
      )}

      {/* New Formula Modal (Unified Product + Phases + Ingredients + Method Builder) */}
      {showNewFormulaModal && (
        <div className="modal-backdrop" onClick={() => setShowNewFormulaModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 680, width: '94vw', overflow: 'hidden' }}>
            <div className="modal-head">
              <h3>{editingCode ? L(`تعديل التركيبة (${editingCode})`, `Edit Formula (${editingCode})`) : L('إنشاء تركيبة منتج وخطوات تصنيعه', 'New Product Formula & Steps')}</h3>
              <button type="button" onClick={() => { setShowNewFormulaModal(false); setEditingCode(null); }}>✕</button>
            </div>
            <form onSubmit={handleCreateFormula} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 14, maxHeight: '78vh', overflowY: 'auto', overflowX: 'hidden', boxSizing: 'border-box' }}>
              <div className="form-row-3">
                <label style={{ minWidth: 0 }}>{L('اسم المنتج', 'Product Name')}
                  <input required style={{ width: '100%', boxSizing: 'border-box' }} placeholder={L('مثلاً: كريم ترطيب أو زيت شعر...', 'e.g. Moisturizing Cream...')} value={newFormula.product_name} onChange={e => setNewFormula({ ...newFormula, product_name: e.target.value })}/>
                </label>
                <label style={{ minWidth: 0 }}>{L('وزن الخلطة القياسي (كجم)', 'Standard Weight (kg)')}
                  <input type="number" min="0.1" step="0.1" required style={{ width: '100%', boxSizing: 'border-box' }} value={newFormula.target_batch_size} onChange={e => {
                    const newSz = Number(e.target.value || 0);
                    const syncedLines = (newFormula.lines || []).map(l => ({
                      ...l,
                      weight_kg: Math.round(((Number(l.percentage || 0) / 100) * newSz) * 1000) / 1000,
                    }));
                    setNewFormula({ ...newFormula, target_batch_size: e.target.value, lines: syncedLines });
                  }}/>
                </label>
                <label style={{ minWidth: 0 }}>{L('الإنتاج القياسي (قطعة/علبة)', 'Std Yield (pcs)')}
                  <input type="number" min="1" style={{ width: '100%', boxSizing: 'border-box' }} placeholder={L('مثلاً 100', 'e.g. 100')} value={newFormula.standard_units} onChange={e => setNewFormula({ ...newFormula, standard_units: e.target.value })}/>
                </label>
              </div>
              {Number(newFormula.standard_units) > 0 && Number(newFormula.target_batch_size) > 0 && (
                <div style={{ fontSize: 11.5, color: 'var(--gold-dark)', background: 'var(--gold-light)', border: '1px solid var(--gold-border)', padding: '6px 10px', borderRadius: 8 }}>
                  {L(
                    `المعيار: ${newFormula.target_batch_size} كجم تُنتج ${newFormula.standard_units} قطعة (متوسط ${Math.round((Number(newFormula.target_batch_size) * 1000 / Number(newFormula.standard_units)) * 10) / 10} جم للقطعة) — عند مضاعفة الطلب تتضاعف أوزان الخامات تلقائياً.`,
                    `Standard: ${newFormula.target_batch_size} kg yields ${newFormula.standard_units} pcs (~${Math.round((Number(newFormula.target_batch_size) * 1000 / Number(newFormula.standard_units)) * 10) / 10} g/pc) — scaling automatically recalculates all ingredients.`
                  )}
                </div>
              )}

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8 }}>
                <strong style={{ fontSize: 13 }}>{L('معايير فحص الجودة للمنتج (اختياري — حسب منتجك)', 'Custom QC Specs (optional)')}</strong>
                <button
                  type="button"
                  className="btn-ghost"
                  style={{ padding: '4px 10px', fontSize: 12 }}
                  onClick={() => setNewFormula(f => ({
                    ...f,
                    qc_specs: [...(f.qc_specs || []), { parameter_name: '', min_spec: '', max_spec: '' }],
                  }))}
                >
                  + {L('إضافة معيار فحص', 'Add QC Spec')}
                </button>
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                {(newFormula.qc_specs || []).map((sp, sIdx) => (
                  <div key={sIdx} className="form-row-spec">
                    <input
                      style={{ width: '100%', boxSizing: 'border-box', fontSize: 12 }}
                      placeholder={L('اسم الاختبار (مثلاً: نسبة الماء، البروتين، pH...)', 'Test name (e.g. Water %, Protein %, pH...)')}
                      value={sp.parameter_name}
                      onChange={e => {
                        const next = [...newFormula.qc_specs];
                        next[sIdx] = { ...sp, parameter_name: e.target.value };
                        setNewFormula({ ...newFormula, qc_specs: next });
                      }}
                    />
                    <input
                      style={{ width: '100%', boxSizing: 'border-box', fontSize: 12 }}
                      placeholder={L('من / القيمة (مثلاً 10%)', 'Min / Value (e.g. 10%)')}
                      value={sp.min_spec}
                      onChange={e => {
                        const next = [...newFormula.qc_specs];
                        next[sIdx] = { ...sp, min_spec: e.target.value };
                        setNewFormula({ ...newFormula, qc_specs: next });
                      }}
                    />
                    <input
                      style={{ width: '100%', boxSizing: 'border-box', fontSize: 12 }}
                      placeholder={L('إلى (اختياري، مثلاً 15%)', 'Max (optional)')}
                      value={sp.max_spec}
                      onChange={e => {
                        const next = [...newFormula.qc_specs];
                        next[sIdx] = { ...sp, max_spec: e.target.value };
                        setNewFormula({ ...newFormula, qc_specs: next });
                      }}
                    />
                    <button
                      type="button"
                      className="btn-ghost"
                      style={{ padding: '4px 8px', color: '#be123c' }}
                      onClick={() => {
                        const next = (newFormula.qc_specs || []).filter((_, i) => i !== sIdx);
                        setNewFormula({ ...newFormula, qc_specs: next });
                      }}
                    >✕</button>
                  </div>
                ))}
              </div>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginTop: 4 }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                  <strong style={{ fontSize: 13 }}>{L('مراحل وخطوات التركيبة (Phases & Materials)', 'Formula Steps & Materials')}</strong>
                  <div style={{ display: 'inline-flex', border: '1px solid var(--border)', borderRadius: 8, overflow: 'hidden', background: 'var(--white)' }}>
                    <button
                      type="button"
                      className={`btn-ghost ${entryMode === 'pct' ? 'active' : ''}`}
                      style={{ border: 0, borderRadius: 0, height: 26, fontSize: 11, padding: '0 9px' }}
                      onClick={() => setEntryMode('pct')}
                    >
                      {L('إدخال بالنسبة %', 'By %')}
                    </button>
                    <button
                      type="button"
                      className={`btn-ghost ${entryMode === 'kg' ? 'active' : ''}`}
                      style={{ border: 0, borderRadius: 0, height: 26, fontSize: 11, padding: '0 9px' }}
                      onClick={() => {
                        const sz = Number(newFormula.target_batch_size || 100);
                        setNewFormula(f => ({
                          ...f,
                          lines: (f.lines || []).map(l => ({ ...l, weight_kg: Math.round(((Number(l.percentage || 0) / 100) * sz) * 1000) / 1000 })),
                        }));
                        setEntryMode('kg');
                      }}
                    >
                      {L('إدخال بالأوزان (كجم)', 'By Weight (kg)')}
                    </button>
                  </div>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                  {(() => {
                    const totalPct = Math.round((newFormula.lines || []).reduce((s, l) => s + Number(l.percentage || 0), 0) * 1000) / 1000;
                    const is100 = Math.abs(totalPct - 100) <= 0.05;
                    return (
                      <>
                        <span className="badge" style={!is100 ? { background: 'var(--rose-light)', color: 'var(--rose-dark)', borderColor: '#f5c6cf' } : {}}>
                          {L('إجمالي النسب:', 'Total %:')} {totalPct}% {is100 ? '✓' : L('(يجب أن يساوي 100%)', '(must be 100%)')}
                        </span>
                        {!is100 && (newFormula.lines || []).length > 0 && (
                          <button
                            type="button"
                            className="btn-ghost"
                            style={{ padding: '4px 10px', fontSize: 11, height: 28 }}
                            onClick={() => {
                              const lines = [...newFormula.lines];
                              const others = lines.slice(1).reduce((s, l) => s + Number(l.percentage || 0), 0);
                              const rem = Math.max(0.01, Math.round((100 - others) * 1000) / 1000);
                              lines[0] = { ...lines[0], percentage: rem };
                              setNewFormula({ ...newFormula, lines });
                            }}
                          >
                            ⚖ {L('موازنة 100%', 'Balance 100%')}
                          </button>
                        )}
                      </>
                    );
                  })()}
                  <button
                    type="button"
                    className="btn-ghost"
                    style={{ padding: '4px 10px', fontSize: 12 }}
                    onClick={() => setNewFormula(f => ({
                      ...f,
                      lines: [...(f.lines || []), { phase: `Phase ${(f.lines || []).length + 1}`, item_id: '', percentage: 10, target_temp: '', notes: '' }],
                    }))}
                  >
                    + {L('إضافة خطوة / خامة', 'Add Step')}
                  </button>
                </div>
              </div>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {(newFormula.lines || []).map((ln, idx) => (
                  <div key={idx} style={{ padding: 12, border: '1px solid var(--border)', borderRadius: 10, background: 'var(--stone-50, #f8fafc)', display: 'flex', flexDirection: 'column', gap: 8, boxSizing: 'border-box' }}>
                    <div className="form-row-phase">
                      <label style={{ fontSize: 11, minWidth: 0 }}>{L('المرحلة (Phase)', 'Phase')}
                        <input required style={{ width: '100%', boxSizing: 'border-box' }} value={ln.phase} onChange={e => {
                          const next = [...newFormula.lines];
                          next[idx] = { ...ln, phase: e.target.value };
                          setNewFormula({ ...newFormula, lines: next });
                        }}/>
                      </label>
                      <label style={{ fontSize: 11, minWidth: 0 }}>{L('المادة الخام / الصنف', 'Material')}
                        <select required style={{ width: '100%', boxSizing: 'border-box' }} value={ln.item_id} onChange={e => {
                          const next = [...newFormula.lines];
                          next[idx] = { ...ln, item_id: e.target.value };
                          setNewFormula({ ...newFormula, lines: next });
                        }}>
                          <option value="">{L('اختر من المخزون...', 'Select item...')}</option>
                          {items.map(it => <option key={it.id} value={it.id}>{it.name} ({it.unit})</option>)}
                        </select>
                      </label>
                      <button
                        type="button"
                        className="btn-ghost"
                        style={{ padding: '6px 10px', color: '#be123c' }}
                        disabled={newFormula.lines.length <= 1}
                        onClick={() => {
                          const next = newFormula.lines.filter((_, i) => i !== idx);
                          setNewFormula({ ...newFormula, lines: next });
                        }}
                      >✕</button>
                    </div>
                    <div className="form-row-2" style={{ gap: 8 }}>
                      {entryMode === 'kg' ? (
                        <label style={{ fontSize: 11, minWidth: 0 }}>
                          {L('الوزن لهذه الخلطة (كجم)', 'Weight (kg)')} <span style={{ color: 'var(--indigo)', fontWeight: 700 }}>(= {ln.percentage}%)</span>
                          <input type="number" step="0.001" min="0.001" required style={{ width: '100%', boxSizing: 'border-box' }} value={ln.weight_kg ?? Math.round(((Number(ln.percentage || 0) / 100) * Number(newFormula.target_batch_size || 0)) * 1000) / 1000} onChange={e => {
                            const next = [...newFormula.lines];
                            next[idx] = { ...ln, weight_kg: e.target.value };
                            const totalW = next.reduce((s, x) => s + Number(x.weight_kg || 0), 0);
                            if (totalW > 0) {
                              let runningPct = 0;
                              next.forEach((x, i) => {
                                if (i === next.length - 1) {
                                  x.percentage = Math.max(0.01, Math.round((100 - runningPct) * 1000) / 1000);
                                } else {
                                  const p = Math.round((Number(x.weight_kg || 0) / totalW) * 100000) / 1000;
                                  x.percentage = p;
                                  runningPct += p;
                                }
                              });
                            }
                            setNewFormula({
                              ...newFormula,
                              target_batch_size: totalW > 0 ? Math.round(totalW * 1000) / 1000 : newFormula.target_batch_size,
                              lines: next,
                            });
                          }}/>
                        </label>
                      ) : (
                        <label style={{ fontSize: 11, minWidth: 0 }}>
                          {L('النسبة %', '%')} <span style={{ color: 'var(--indigo)', fontWeight: 700 }}>(= {Math.round(((Number(ln.percentage || 0) / 100) * Number(newFormula.target_batch_size || 0)) * 100) / 100} kg)</span>
                          <input type="number" step="0.01" min="0.01" max="100" required style={{ width: '100%', boxSizing: 'border-box' }} value={ln.percentage} onChange={e => {
                            const next = [...newFormula.lines];
                            next[idx] = {
                              ...ln,
                              percentage: e.target.value,
                              weight_kg: Math.round(((Number(e.target.value || 0) / 100) * Number(newFormula.target_batch_size || 0)) * 1000) / 1000,
                            };
                            setNewFormula({ ...newFormula, lines: next });
                          }}/>
                        </label>
                      )}
                      <label style={{ fontSize: 11, minWidth: 0 }}>{L('الحرارة (اختياري)', 'Temp (optional)')}
                        <input style={{ width: '100%', boxSizing: 'border-box' }} placeholder={L('بدون تسخين أو مثلاً 75°C', 'No heat, or e.g. 75°C')} value={ln.target_temp} onChange={e => {
                          const next = [...newFormula.lines];
                          next[idx] = { ...ln, target_temp: e.target.value };
                          setNewFormula({ ...newFormula, lines: next });
                        }}/>
                      </label>
                    </div>
                    <input
                      placeholder={L('وصف الخطوة: مثلاً تقليب فقط بدون تسخين، أو تسخن لـ 75°C...', 'Step instruction: e.g. Stir only (no heat), or heat to 75°C...')}
                      value={ln.notes}
                      onChange={e => {
                        const next = [...newFormula.lines];
                        next[idx] = { ...ln, notes: e.target.value };
                        setNewFormula({ ...newFormula, lines: next });
                      }}
                      style={{ fontSize: 12, width: '100%', boxSizing: 'border-box' }}
                    />
                  </div>
                ))}
              </div>

              <button type="submit" className="btn-primary">{L('حفظ التركيبة بالكامل ✓', 'Save Complete Formula ✓')}</button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
