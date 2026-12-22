@verbatim
// Stage 5: Quality Control & QA Batch Release (Pending Batches Table + Inspection Modal -> Auto-adds Finished Good Lot to Stock)
function Quality({ notify, navigate }) {
  const { L } = useLang();
  const [sampleNumber, setSampleNumber] = useState('default');
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [modalLoading, setModalLoading] = useState(false);
  const [showInspectModal, setShowInspectModal] = useState(false);
  const [releasedLot, setReleasedLot] = useState(null);
  const [filter, setFilter] = useState('pending');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const pageSize = 8;
  const [editedResults, setEditedResults] = useState({});
  const [packGrams, setPackGrams] = useState('');
  const [outputQty, setOutputQty] = useState('');
  const [outputUnit, setOutputUnit] = useState('pcs');
  const [sigPassword, setSigPassword] = useState('');

  const loadSample = async (sn, isModal = false) => {
    if (isModal) setModalLoading(true);
    else if (!data) setLoading(true);
    try {
      const res = await fetch(`/api/v1/quality/${encodeURIComponent(sn || sampleNumber || 'default')}`).then(r => r.json());
      setData(res);
      const initRes = {};
      (res.tests || []).forEach(t => { initRes[t.id] = t.actual_result || ''; });
      setEditedResults(initRes);
    } catch (e) {}
    setLoading(false);
    setModalLoading(false);
  };

  useEffect(() => { loadSample(sampleNumber); }, [sampleNumber]);
  useEffect(() => { setPage(1); }, [filter, search]);

  const openInspect = (sn) => {
    setSampleNumber(sn);
    setPackGrams('');
    setOutputQty('');
    setOutputUnit('pcs');
    setShowInspectModal(true);
    loadSample(sn, true);
  };

  const handleSaveTest = async (test, nextStatus, nextActual) => {
    try {
      const { ok, errorMsg } = await apiJson('/api/v1/quality/test/update', {
        method: 'POST',
        body: JSON.stringify({
          testId: test.id,
          actualResult: nextActual ?? editedResults[test.id] ?? test.actual_result,
          status: nextStatus ?? test.status,
        }),
      });
      if (!ok) { notify(errorMsg || L('فشل التحديث', 'Update failed')); return; }
      notify(L(`تم تحديث اختبار ${test.parameter_name}`, `Updated ${test.parameter_name}`));
      loadSample(data.sample.sampleNumber, true);
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const handleRelease = async (batchNum, useCustomOutput = false) => {
    try {
      const targetBatch = batchNum || data?.sample?.batchNumber;
      const bodyPayload = { batchNumber: targetBatch };
      if (sigPassword) {
        bodyPayload.password = sigPassword;
      }
      if (useCustomOutput && Number(outputQty) > 0) {
        bodyPayload.output_qty = Number(outputQty);
        bodyPayload.output_unit = outputUnit || 'pcs';
      }
      const { ok, data: json, errorMsg } = await apiJson('/api/v1/quality/release', {
        method: 'POST',
        body: JSON.stringify(bodyPayload),
      });
      if (!ok) { notify(errorMsg || L('فشل الإفراج', 'Release failed')); return; }
      setSigPassword('');
      setReleasedLot(json.finishedGoodLot);
      setShowInspectModal(false);
      notify(L(`تم الإفراج عن التشغيلة وإضافة المنتج التام للمخزون (${json.finishedGoodLot || ''})`, `Batch released to Finished Goods stock!`));
      loadSample(data?.sample?.sampleNumber || 'default');
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const handleReject = async (batchNum) => {
    try {
      const targetBatch = batchNum || data?.sample?.batchNumber;
      const { ok, errorMsg } = await apiJson('/api/v1/quality/reject', {
        method: 'POST',
        body: JSON.stringify({ batchNumber: targetBatch, disposition: 'Rejected' }),
      });
      if (!ok) { notify(errorMsg || L('فشل الرفض', 'Reject failed')); return; }
      setShowInspectModal(false);
      notify(L('تم رفض التشغيلة ووضعها في الحجر', 'Batch rejected and placed on Hold'));
      loadSample(data?.sample?.sampleNumber || 'default');
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  if (loading || !data?.sample) return <Loader text={L('جاري تحميل بيانات الجودة...', 'Loading QC/QA...')}/>;

  const s = data.sample;
  const tests = data.tests || [];
  const allSamples = data.allSamples || [];
  const stats = data.stats || {};

  const pendingCount = allSamples.filter(x => x.status === 'Pending QA release').length;

  const filteredSamples = allSamples.filter(x => {
    const q = search.toLowerCase();
    const matchSearch = !q || `${x.sample_number} ${x.batch_number} ${x.product_name}`.toLowerCase().includes(q);
    if (!matchSearch) return false;
    if (filter === 'pending') return x.status === 'Pending QA release';
    if (filter === 'approved') return x.status === 'Approved';
    if (filter === 'rejected') return x.status === 'Rejected';
    return true;
  });

  const totalPages = Math.max(1, Math.ceil(filteredSamples.length / pageSize));
  const safePage = Math.min(page, totalPages);
  const pagedSamples = filteredSamples.slice((safePage - 1) * pageSize, safePage * pageSize);

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المرحلة ٥ من ٦', 'STAGE 5 OF 6')}</span>
          <h1>{L('فحص الجودة والإفراج النهائي للمخزن', 'Quality Control & Release to Stock')}</h1>
          <p>{L('كل تشغيلة بتخلص التصنيع بتنزل هنا تلقائياً — بعد الفحص اضغط «اعتماد للمخزون» عشان تدخل مخزن المنتج التام وتبقى جاهزة للبيع.', 'Completed batches arrive here automatically — Release to add Finished Goods to Inventory for sales.')}</p>
        </div>
        {navigate && (
          <div className="head-actions">
            <Button variant="primary" icon="scan" onClick={() => navigate('vision_qc')}>
              {L('فحص العبوات بالذكاء الاصطناعي (AI)', 'AI Vision Inspection')}
            </Button>
          </div>
        )}
      </div>

      <CycleBar currentPage="quality" navigate={navigate}/>

      {releasedLot && (
        <div className="shortage-banner ok" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 16 }}>
          <div>
            <strong>✓ {L('تم الإفراج بنجاح وإضافة المنتج التام للمخزون:', 'Released & Added to Finished Goods Stock:')}</strong> <code>{releasedLot}</code>
          </div>
          <button className="btn-primary" onClick={() => navigate('trace')}>{L('المرحلة ٦: المبيعات والتتبع ←', 'Stage 6: Sales & Traceability →')}</button>
        </div>
      )}

      {/* Searchable, Filterable QC Samples Table */}
      <div className="card card-pad">
        <div className="filter-toolbar">
          <div className="filter-pills">
            {[
              ['pending', `${L('بانتظار الجودة', 'Pending QA')} (${pendingCount})`],
              ['all', `${L('الكل', 'All')} (${allSamples.length})`],
              ['approved', L('مفرج للمخزون', 'Released')],
              ['rejected', L('مرفوض', 'Rejected')],
            ].map(([k, lbl]) => (
              <button key={k} className={`btn-ghost ${filter === k ? 'active' : ''}`} onClick={() => setFilter(k)}>{lbl}</button>
            ))}
          </div>
          <input
            className="erp-input"
            placeholder={L('بحث باسم المنتج أو التشغيلة أو العينة...', 'Search product, batch # or sample...')}
            value={search}
            onChange={e => setSearch(e.target.value)}
            style={{ minWidth: 240 }}
          />
        </div>

        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>{L('رقم العينة', 'Sample #')}</th>
                <th>{L('رقم التشغيلة', 'Batch #')}</th>
                <th>{L('المنتج', 'Product')}</th>
                <th>{L('الكمية', 'Batch Qty')}</th>
                <th>{L('الحالة', 'Status')}</th>
                <th>{L('إجراء', 'Actions')}</th>
              </tr>
            </thead>
            <tbody>
              {pagedSamples.length === 0 ? (
                <tr><td colSpan="6" style={{ textAlign: 'center', color: 'var(--slate-400)', padding: 24 }}>{L('لا توجد عينات في هذا التصنيف', 'No samples found')}</td></tr>
              ) : pagedSamples.map(x => (
                <tr key={x.sample_number}>
                  <td><strong>{x.sample_number}</strong></td>
                  <td><code>{x.batch_number}</code></td>
                  <td><strong>{x.product_name}</strong></td>
                  <td>{x.target_size ? `${Number(x.target_size).toLocaleString()} kg` : '-'}</td>
                  <td>
                    <Status type={x.status === 'Approved' ? 'approved' : (x.status === 'Rejected' ? 'danger' : 'warning')}>
                      {x.status === 'Approved' ? L('مفرج للمخزون ✓', 'Released ✓') : (x.status === 'Rejected' ? L('مرفوض', 'Rejected') : L('بانتظار الإفراج', 'Pending QA'))}
                    </Status>
                  </td>
                  <td>
                    <div className="td-actions">
                      <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => openInspect(x.sample_number)}>
                        {x.status === 'Pending QA release' ? L('فحص التحاليل', 'Inspect Tests') : L('عرض التقرير', 'View Report')}
                      </button>
                      {x.status === 'Pending QA release' && (
                        <button className="btn-primary" style={{ padding: '4px 10px', fontSize: 12 }} onClick={() => handleRelease(x.batch_number)}>
                          {L('اعتماد للمخزون ✓', 'Release ✓')}
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {totalPages > 1 && (
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginTop: 14, paddingTop: 12, borderTop: '1px solid var(--border)', fontSize: 12 }}>
            <span style={{ color: 'var(--slate-500)' }}>{L(`صفحة ${safePage} من ${totalPages}`, `Page ${safePage} of ${totalPages}`)}</span>
            <div style={{ display: 'flex', gap: 6 }}>
              <button className="btn-ghost" disabled={safePage <= 1} onClick={() => setPage(p => Math.max(1, p - 1))}>{L('← السابق', '← Prev')}</button>
              <button className="btn-ghost" disabled={safePage >= totalPages} onClick={() => setPage(p => Math.min(totalPages, p + 1))}>{L('التالي →', 'Next →')}</button>
            </div>
          </div>
        )}
      </div>

      <div className="handoff-bar">
        <span>{L('بعد اعتماد المنتج التام في الجودة، روح للمبيعات عشان تصرفه للعملاء.', 'After releasing Finished Goods, move to Sales & Traceability to dispatch orders.')}</span>
        <button className="btn-primary" onClick={() => navigate('trace')}>{L('المرحلة ٦: المبيعات والتتبع ←', 'Stage 6: Sales & Traceability →')}</button>
      </div>

      {/* Lab Inspection & Release Modal */}
      {showInspectModal && (
        <div className="modal-backdrop" onClick={() => setShowInspectModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 820 }}>
            <div className="modal-head">
              <div>
                <h3 style={{ margin: 0 }}>{s.productName} — <code>{s.batchNumber}</code></h3>
                <div style={{ fontSize: 12, color: 'var(--slate-500)', marginTop: 2 }}>{s.sampleNumber} · {L('نسبة المطابقة:', 'Conformance:')} <strong>{stats.conformanceRate}%</strong> ({stats.passed}/{stats.total})</div>
              </div>
              <button type="button" onClick={() => setShowInspectModal(false)}>✕</button>
            </div>

            <div className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
              {modalLoading ? (
                <Loader text={L('جاري تحميل نتائج الفحص...', 'Loading lab tests...')}/>
              ) : (
                <>
                  <div className="table-wrap modal-table-desktop">
                    <table>
                      <thead>
                        <tr>
                          <th>{L('الاختبار', 'Parameter')}</th>
                          <th>{L('المواصفة القياسية', 'Specification')}</th>
                          <th>{L('النتيجة الفعلية (قابلة للتعديل)', 'Actual Result')}</th>
                          <th>{L('الحالة (اضغط للتبديل)', 'Status')}</th>
                        </tr>
                      </thead>
                      <tbody>
                        {tests.map(t => (
                          <tr key={t.id}>
                            <td><strong>{t.parameter_name}</strong></td>
                            <td style={{ fontSize: 12, color: 'var(--slate-500)' }}>{t.min_spec}{t.max_spec && t.max_spec !== t.min_spec ? ` — ${t.max_spec}` : ''}</td>
                            <td>
                              <input
                                value={editedResults[t.id] ?? t.actual_result ?? ''}
                                onChange={e => setEditedResults({ ...editedResults, [t.id]: e.target.value })}
                                onBlur={() => {
                                  if ((editedResults[t.id] ?? '') !== (t.actual_result ?? '')) {
                                    handleSaveTest(t, t.status, editedResults[t.id]);
                                  }
                                }}
                                style={{ padding: '4px 8px', borderRadius: 6, border: '1px solid var(--border)', fontSize: 12, width: '100%', maxWidth: 200 }}
                              />
                            </td>
                            <td>
                              <button
                                type="button"
                                className="btn-ghost"
                                onClick={() => handleSaveTest(t, t.status === 'Pass' ? 'Fail' : 'Pass', editedResults[t.id])}
                                style={{ padding: '4px 10px', height: 28 }}
                              >
                                <Status type={t.status === 'Pass' ? 'approved' : 'danger'}>{t.status}</Status>
                              </button>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>

                  <div className="modal-cards-mobile">
                    {tests.map(t => (
                      <div key={`qm-${t.id}`} className={`m-data-card ${t.status === 'Fail' ? 'danger' : ''}`}>
                        <div className="m-data-head">
                          <div>
                            <div className="m-data-title">{t.parameter_name}</div>
                            <div className="m-data-sub">{L('المواصفة:', 'Spec:')} {t.min_spec}{t.max_spec && t.max_spec !== t.min_spec ? ` — ${t.max_spec}` : ''}</div>
                          </div>
                          <button
                            type="button"
                            className="btn-ghost"
                            onClick={() => handleSaveTest(t, t.status === 'Pass' ? 'Fail' : 'Pass', editedResults[t.id])}
                            style={{ padding: '3px 8px', height: 28 }}
                          >
                            <Status type={t.status === 'Pass' ? 'approved' : 'danger'}>{t.status}</Status>
                          </button>
                        </div>
                        <label style={{ fontSize: 11.5 }}>
                          {L('النتيجة الفعلية (تُحفظ عند الخروج من الحقل)', 'Actual Result')}
                          <input
                            value={editedResults[t.id] ?? t.actual_result ?? ''}
                            onChange={e => setEditedResults({ ...editedResults, [t.id]: e.target.value })}
                            onBlur={() => {
                              if ((editedResults[t.id] ?? '') !== (t.actual_result ?? '')) {
                                handleSaveTest(t, t.status, editedResults[t.id]);
                              }
                            }}
                          />
                        </label>
                      </div>
                    ))}
                  </div>

                  {s.status === 'Pending QA release' && (() => {
                    const currentSampleRow = allSamples.find(x => x.batch_number === s.batchNumber);
                    const batchKg = Number(currentSampleRow?.target_size || 100);
                    return (
                    <>
                      <div style={{ padding: 12, background: 'var(--stone-50, #f8fafc)', borderRadius: 10, border: '1px solid var(--border)', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 10, alignItems: 'end', fontSize: 12 }}>
                        <div>
                          <span style={{ color: 'var(--slate-500)' }}>{L('وزن التشغيلة:', 'Batch Weight:')}</span>
                          <div style={{ fontWeight: 800, fontSize: 14 }}>{batchKg} kg</div>
                        </div>
                        <label>
                          {L('وزن العبوة (جم) — لحساب العدد:', 'Pack Weight (g):')}
                          <input
                            type="number"
                            min="1"
                            placeholder={L('مثلاً 50 جم', 'e.g. 50g')}
                            value={packGrams}
                            onChange={e => {
                              const g = e.target.value;
                              setPackGrams(g);
                              if (Number(g) > 0) {
                                setOutputQty(String(Math.floor((batchKg * 1000) / Number(g))));
                                setOutputUnit('pcs');
                              }
                            }}
                            style={{ width: '100%', boxSizing: 'border-box', marginTop: 4 }}
                          />
                        </label>
                        <label>
                          {L('الكمية النهائية للمخزون:', 'Final Stock Qty:')}
                          <input
                            type="number"
                            min="1"
                            placeholder={String(batchKg)}
                            value={outputQty}
                            onChange={e => setOutputQty(e.target.value)}
                            style={{ width: '100%', boxSizing: 'border-box', marginTop: 4 }}
                          />
                        </label>
                        <label>
                          {L('الوحدة:', 'Unit:')}
                          <select value={outputUnit} onChange={e => setOutputUnit(e.target.value)} style={{ width: '100%', boxSizing: 'border-box', marginTop: 4 }}>
                            <option value="pcs">{L('علبة / قطعة (pcs)', 'Packs / Pcs')}</option>
                            <option value="kg">{L('كيلوجرام (kg)', 'Kilogram (kg)')}</option>
                            <option value="box">{L('كرتونة (box)', 'Box')}</option>
                          </select>
                        </label>
                      </div>
                      <div style={{ display: 'flex', flexWrap: 'wrap', justifyContent: 'space-between', alignItems: 'center', gap: 10, paddingTop: 10, borderTop: '1px solid var(--border)' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 8, flex: 1, minWidth: 220 }}>
                          <input
                            type="password"
                            className="erp-input"
                            placeholder={L('كلمة المرور للتوقيع الإلكتروني (21 CFR Part 11)', 'Password to re-sign (21 CFR Part 11)')}
                            value={sigPassword}
                            onChange={e => setSigPassword(e.target.value)}
                            style={{ width: '100%', maxWidth: 290, fontSize: 12 }}
                          />
                        </div>
                        <div style={{ display: 'flex', gap: 8 }}>
                          <button className="btn-ghost" style={{ color: '#be123c' }} onClick={() => handleReject(s.batchNumber)}>{L('رفض / حجر التشغيلة', 'Reject / Hold')}</button>
                          <button className="btn-primary" disabled={(stats.failed || 0) > 0} onClick={() => handleRelease(s.batchNumber, true)}>
                            {(stats.failed || 0) > 0 ? L('ممنوع الإفراج (يوجد فشل)', 'Blocked (Failed Test)') : L('اعتماد وإفراج للمخزون ✓', 'Approve & Release to Stock ✓')}
                          </button>
                        </div>
                      </div>
                    </>
                    );
                  })()}
                </>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
