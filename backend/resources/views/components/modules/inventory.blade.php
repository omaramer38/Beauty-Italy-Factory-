@verbatim
// Stage 2: Inventory & QC Gate (Lots, Quarantine -> Approved, Master Items, Details in Modal)
function Inventory({ notify, navigate, initialLotNumber }) {
  const { L } = useLang();
  const [tab, setTab] = useState('lots');
  const [filter, setFilter] = useState('all');
  const [groupByItem, setGroupByItem] = useState(true);
  const [search, setSearch] = useState(initialLotNumber || '');
  const [page, setPage] = useState(1);
  const pageSize = 8;
  const [lots, setLots] = useState([]);
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [detailLot, setDetailLot] = useState(null);
  const [itemLotsModal, setItemLotsModal] = useState(null);
  const [ledger, setLedger] = useState([]);
  const [showReceiptModal, setShowReceiptModal] = useState(false);
  const [showItemModal, setShowItemModal] = useState(false);

  const [receiptForm, setReceiptForm] = useState({ item_id: '', lot_number: '', quantity: 100, storage_location: 'WH-RAW-A01', supplier_name: '' });
  const [itemForm, setItemForm] = useState({ code: '', name: '', type: 'raw_material', unit: 'kg', cost_per_unit: 20 });

  const loadAll = async () => {
    setLoading(true);
    try {
      const [lotsRes, itemsRes] = await Promise.all([
        fetch('/api/v1/lots').then(r => r.json()),
        fetch('/api/v1/items').then(r => r.json()),
      ]);
      setLots(lotsRes.lots || lotsRes || []);
      setItems(itemsRes.items || itemsRes || []);
    } catch (e) {}
    setLoading(false);
  };

  useEffect(() => { loadAll(); }, []);
  useEffect(() => { setPage(1); }, [tab, filter, groupByItem, search]);

  const openLotDetails = async (lot) => {
    const lotNo = lot.lot || lot.lot_number;
    setDetailLot(lot);
    setLedger([]);
    if (!lotNo) return;
    try {
      const res = await fetch(`/api/v1/lots/${encodeURIComponent(lotNo)}/ledger`).then(r => r.json());
      setLedger(Array.isArray(res.ledger) ? res.ledger : (Array.isArray(res) ? res : []));
    } catch (e) {
      setLedger([]);
    }
  };

  const changeLotStatus = async (lot, newStatus) => {
    const lotNo = lot.lot || lot.lot_number;
    const rawQty = lot.raw_qty ?? lot.quantity ?? 0;
    try {
      const { ok, errorMsg } = await apiJson(`/api/v1/lots/${lot.id}`, {
        method: 'PUT',
        body: JSON.stringify({
          quantity: rawQty,
          status: newStatus,
          reason: `Status changed to ${newStatus} from Inventory Gate`,
        }),
      });
      if (!ok) {
        notify(errorMsg || L('تعذر تحديث حالة اللوط', 'Failed to update lot'));
        return;
      }
      notify(L(`تم تحويل اللوط ${lotNo} إلى ${newStatus}`, `Lot ${lotNo} set to ${newStatus}`));
      loadAll();
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const handleCreateReceipt = async (e) => {
    e.preventDefault();
    try {
      const { ok, errorMsg } = await apiJson('/api/v1/lots/receipt', {
        method: 'POST',
        body: JSON.stringify(receiptForm),
      });
      if (!ok) { notify(errorMsg || L('خطأ في الإضافة', 'Failed')); return; }
      notify(L('تم استلام اللوط في الحجر الصحي', 'Lot received into Quarantine'));
      setShowReceiptModal(false);
      setReceiptForm({ item_id: '', lot_number: '', quantity: 100, storage_location: 'WH-RAW-A01', supplier_name: '' });
      loadAll();
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const handleCreateItem = async (e) => {
    e.preventDefault();
    try {
      const { ok, errorMsg } = await apiJson('/api/v1/items', {
        method: 'POST',
        body: JSON.stringify(itemForm),
      });
      if (!ok) { notify(errorMsg || L('خطأ في الحفظ', 'Failed')); return; }
      notify(L('تم إضافة الصنف بنجاح', 'Item created'));
      setShowItemModal(false);
      setItemForm({ code: '', name: '', type: 'raw_material', unit: 'kg', cost_per_unit: 20 });
      loadAll();
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const filteredLots = lots.filter(l => {
    const lotNo = l.lot || l.lot_number || '';
    const itemName = l.name || l.item_name || '';
    const itemCode = l.code || l.item_code || '';
    const itemType = l.type || l.item_type || '';
    const matchSearch = !search || `${lotNo} ${itemName} ${itemCode}`.toLowerCase().includes(search.toLowerCase());
    if (!matchSearch) return false;
    if (filter === 'quarantine') return l.status === 'Quarantine';
    if (filter === 'approved') return l.status === 'Approved';
    if (filter === 'finished') return itemType === 'finished_good';
    if (filter === 'raw') return itemType === 'raw_material';
    if (filter === 'packaging') return itemType === 'packaging';
    return true;
  });

  if (loading) return <Loader text={L('جاري تحميل المخزون...', 'Loading inventory...')}/>;

  const qCount = lots.filter(l => l.status === 'Quarantine').length;

  // Compute stock totals per item (Approved, Quarantine, Rejected)
  const stockByItem = {};
  lots.forEach(l => {
    const key = l.item_id || l.code || l.item_code || l.name || l.item_name;
    if (!key) return;
    if (!stockByItem[key]) stockByItem[key] = { approved: 0, quarantine: 0, rejected: 0, unit: l.unit || 'kg' };
    const qty = Number(l.raw_qty ?? l.quantity ?? 0);
    if (l.status === 'Approved') stockByItem[key].approved += qty;
    else if (l.status === 'Quarantine') stockByItem[key].quarantine += qty;
    else stockByItem[key].rejected += qty;
  });

  // Compute summary totals for currently filtered lots
  const filteredTotals = filteredLots.reduce((acc, l) => {
    const qty = Number(l.raw_qty ?? l.quantity ?? 0);
    if (l.status === 'Approved') acc.approved += qty;
    else if (l.status === 'Quarantine') acc.quarantine += qty;
    else acc.rejected += qty;
    return acc;
  }, { approved: 0, quarantine: 0, rejected: 0 });

  // Group lots by item for the non-duplicated view
  const groupedLots = Object.values(filteredLots.reduce((acc, l) => {
    const itemName = l.name || l.item_name || '-';
    const itemCode = l.code || l.item_code || '';
    const key = l.item_id || itemCode || itemName;
    if (!acc[key]) acc[key] = { key, itemName, itemCode, unit: l.unit || 'kg', approved: 0, quarantine: 0, rejected: 0, count: 0 };
    const qty = Number(l.raw_qty ?? l.quantity ?? 0);
    if (l.status === 'Approved') acc[key].approved += qty;
    else if (l.status === 'Quarantine') acc[key].quarantine += qty;
    else acc[key].rejected += qty;
    acc[key].count += 1;
    return acc;
  }, {}));

  const activeRows = tab === 'lots' ? (groupByItem ? groupedLots : filteredLots) : items;
  const totalPages = Math.max(1, Math.ceil(activeRows.length / pageSize));
  const safePage = Math.min(page, totalPages);
  const pagedGroupedLots = groupedLots.slice((safePage - 1) * pageSize, safePage * pageSize);
  const pagedLots = filteredLots.slice((safePage - 1) * pageSize, safePage * pageSize);
  const pagedItems = items.slice((safePage - 1) * pageSize, safePage * pageSize);

  const renderPager = () => totalPages > 1 && (
    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginTop: 14, paddingTop: 12, borderTop: '1px solid var(--border)', fontSize: 12 }}>
      <span style={{ color: 'var(--slate-500)' }}>
        {L(`صفحة ${safePage} من ${totalPages} (${activeRows.length} سجل)`, `Page ${safePage} of ${totalPages} (${activeRows.length} records)`)}
      </span>
      <div style={{ display: 'flex', gap: 6 }}>
        <button className="btn-ghost" disabled={safePage <= 1} onClick={() => setPage(p => Math.max(1, p - 1))}>{L('← السابق', '← Prev')}</button>
        <button className="btn-ghost" disabled={safePage >= totalPages} onClick={() => setPage(p => Math.min(totalPages, p + 1))}>{L('التالي →', 'Next →')}</button>
      </div>
    </div>
  );

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المرحلة ٢ من ٦', 'STAGE 2 OF 6')}</span>
          <h1>{L('المخزون وبوابة اعتماد الخامات', 'Inventory & QC Gate')}</h1>
          <p>{L('أي خامة تدخل الحجر الصحي (Quarantine) لازم تتعتمد هنا (Approve) عشان تقدر تستخدمها في التصنيع.', 'Quarantine lots must be Approved here before production can consume them.')}</p>
        </div>
        <div className="head-actions">
          <button className={`btn-ghost ${tab === 'lots' ? 'active' : ''}`} onClick={() => setTab('lots')}>{L('اللوتات', 'Lots')} ({lots.length})</button>
          <button className={`btn-ghost ${tab === 'items' ? 'active' : ''}`} onClick={() => setTab('items')}>{L('دليل الأصناف', 'Items')} ({items.length})</button>
          <button className="btn-ghost" onClick={() => setShowItemModal(true)}>+ {L('صنف جديد', 'New Item')}</button>
          <button className="btn-primary" onClick={() => navigate('procurement')}>+ {L('شراء واستلام خامة (فاتورة)', 'Purchase & Receive')}</button>
        </div>
      </div>

      <CycleBar currentPage="inventory" navigate={navigate}/>

      {tab === 'lots' ? (
        <div className="card" style={{ padding: 18 }}>
          <div className="filter-toolbar">
            <div className="filter-pills">
              {[
                ['all', L('الكل', 'All')],
                ['quarantine', `${L('حجر صحي', 'Quarantine')} (${qCount})`],
                ['approved', L('معتمد', 'Approved')],
                ['raw', L('مواد خام', 'Raw Materials')],
                ['packaging', L('تعبئة وتغليف', 'Packaging')],
                ['finished', L('منتج تام', 'Finished Goods')],
              ].map(([k, lbl]) => (
                <button key={k} className={`btn-ghost ${filter === k ? 'active' : ''}`} onClick={() => { setFilter(k); if (k === 'quarantine') setGroupByItem(false); }}>{lbl}</button>
              ))}
              <button
                className={`btn-ghost ${groupByItem ? 'active' : ''}`}
                onClick={() => setGroupByItem(g => !g)}
                title={L('عرض إجمالي كل صنف بدون تكرار', 'Show total per item without duplicates')}
              >
                {groupByItem ? L('تجميع حسب الصنف ✓', 'Grouped by Item ✓') : L('عرض كل لوت منفصل', 'Individual Lots')}
              </button>
            </div>
            <input
              className="erp-input"
              placeholder={L('بحث برقم اللوط أو اسم المادة...', 'Search lot # or material...')}
              value={search}
              onChange={e => setSearch(e.target.value)}
              style={{ minWidth: 230 }}
            />
          </div>

          <div style={{ display: 'flex', gap: 14, flexWrap: 'wrap', padding: '10px 14px', marginBottom: 12, background: 'var(--stone-50, #f8fafc)', borderRadius: 8, border: '1px solid var(--border)', fontSize: 12 }}>
            <span>{L('عدد اللوتات:', 'Lots:')} <strong>{filteredLots.length}</strong></span>
            <span style={{ color: 'var(--emerald-dark, #065f46)' }}>{L('إجمالي المعتمد المتاح:', 'Total Approved:')} <strong>{filteredTotals.approved.toLocaleString()}</strong></span>
            <span style={{ color: 'var(--amber-dark, #92400e)' }}>{L('في الحجر الصحي:', 'In Quarantine:')} <strong>{filteredTotals.quarantine.toLocaleString()}</strong></span>
            {filteredTotals.rejected > 0 && (
              <span style={{ color: '#be123c' }}>{L('مرفوض:', 'Rejected:')} <strong>{filteredTotals.rejected.toLocaleString()}</strong></span>
            )}
          </div>

          <div className="table-wrap">
            {groupByItem ? (
              <table>
                <thead>
                  <tr>
                    <th>{L('الصنف', 'Item')}</th>
                    <th>{L('الرصيد المعتمد', 'Approved Qty')}</th>
                    <th>{L('حجر صحي', 'Quarantine Qty')}</th>
                    <th>{L('عدد اللوتات', 'Lots')}</th>
                    <th>{L('إجراء', 'Actions')}</th>
                  </tr>
                </thead>
                <tbody>
                  {pagedGroupedLots.map(g => (
                    <tr key={g.key}>
                      <td>
                        <strong>{g.itemName}</strong>
                        {g.itemCode && <div style={{ fontSize: 11, color: 'var(--slate-400)' }}>{g.itemCode}</div>}
                      </td>
                      <td><strong style={{ color: g.approved > 0 ? 'var(--emerald-dark, #065f46)' : 'var(--slate-400)' }}>{g.approved.toLocaleString()} {g.unit}</strong></td>
                      <td style={{ color: g.quarantine > 0 ? 'var(--amber-dark, #92400e)' : 'var(--slate-400)' }}>{g.quarantine.toLocaleString()} {g.unit}</td>
                      <td><span className="badge">{g.count}</span></td>
                      <td>
                        <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 11 }} onClick={() => setItemLotsModal({ key: g.key, itemName: g.itemName, itemCode: g.itemCode })}>
                          {L('تفاصيل اللوتات', 'View Lots')}
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : (
            <table>
              <thead>
                <tr>
                  <th>{L('رقم اللوط', 'Lot #')}</th>
                  <th>{L('الصنف', 'Item')}</th>
                  <th>{L('الكمية', 'Quantity')}</th>
                  <th>{L('المكان', 'Location')}</th>
                  <th>{L('الصلاحية FEFO', 'Expiry')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                  <th>{L('إجراء', 'Actions')}</th>
                </tr>
              </thead>
              <tbody>
                {pagedLots.map(l => {
                  const lotNo = l.lot || l.lot_number;
                  const itemName = l.name || l.item_name;
                  const rawQty = l.raw_qty ?? l.quantity ?? 0;
                  const loc = l.location || l.storage_location;
                  const exp = l.expiry || l.expiry_date || '-';
                  return (
                  <tr key={l.id}>
                    <td><strong>{lotNo}</strong></td>
                    <td>{itemName}</td>
                    <td><strong>{Number(rawQty).toLocaleString()} {l.unit}</strong></td>
                    <td>{loc}</td>
                    <td>{exp}</td>
                    <td>
                      <Status type={l.status === 'Approved' ? 'approved' : (l.status === 'Quarantine' ? 'warning' : 'danger')}>
                        {l.status}
                      </Status>
                    </td>
                    <td>
                      <div className="td-actions">
                        {l.status === 'Quarantine' && (
                          <>
                            <button className="btn-primary" style={{ padding: '4px 10px', fontSize: 11 }} onClick={() => changeLotStatus(l, 'Approved')}>{L('اعتماد', 'Approve')}</button>
                            <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 11, color: '#be123c' }} onClick={() => changeLotStatus(l, 'Rejected')}>{L('رفض', 'Reject')}</button>
                          </>
                        )}
                        <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 11 }} onClick={() => openLotDetails(l)}>{L('التفاصيل والسجل', 'Details & Ledger')}</button>
                      </div>
                    </td>
                  </tr>
                  );
                })}
              </tbody>
            </table>
            )}
          </div>
          {renderPager()}
        </div>
      ) : (
        <div className="card" style={{ padding: 18 }}>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('الكود', 'Code')}</th>
                  <th>{L('الاسم', 'Name')}</th>
                  <th>{L('النوع', 'Type')}</th>
                  <th>{L('الرصيد المعتمد', 'Approved Stock')}</th>
                  <th>{L('حجر صحي', 'Quarantine')}</th>
                  <th>{L('الوحدة', 'Unit')}</th>
                  <th>{L('التكلفة/وحدة', 'Cost')}</th>
                  <th>{L('قيمة الرصيد', 'Stock Value')}</th>
                  <th>{L('إجراء', 'Actions')}</th>
                </tr>
              </thead>
              <tbody>
                {pagedItems.map(it => {
                  const st = stockByItem[it.id] || stockByItem[it.code] || stockByItem[it.name] || { approved: 0, quarantine: 0 };
                  const unitCost = Number(it.cost_per_unit || 0);
                  const totalVal = Math.round(st.approved * unitCost * 100) / 100;
                  return (
                  <tr key={it.id}>
                    <td><strong>{it.code}</strong></td>
                    <td>{it.name}</td>
                    <td>{it.type}</td>
                    <td><strong style={{ color: st.approved > 0 ? 'var(--emerald-dark, #065f46)' : 'var(--slate-400)' }}>{st.approved.toLocaleString()} {it.unit}</strong></td>
                    <td style={{ color: st.quarantine > 0 ? 'var(--amber-dark, #92400e)' : 'var(--slate-400)' }}>{st.quarantine.toLocaleString()} {it.unit}</td>
                    <td>{it.unit}</td>
                    <td>€{unitCost}</td>
                    <td><strong>€{totalVal.toLocaleString()}</strong></td>
                    <td>
                      <button className="btn-ghost" style={{ padding: '4px 10px', fontSize: 11 }} onClick={() => setItemLotsModal({ key: it.id || it.code || it.name, itemName: it.name, itemCode: it.code })}>
                        {L('عرض اللوتات', 'View Lots')}
                      </button>
                    </td>
                  </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
          {renderPager()}
        </div>
      )}

      <div className="handoff-bar">
        <span>{L('بعد اعتماد الخامات، روح للتركيبات عشان تفحص الجاهزية وتطلق تشغيلة إنتاج.', 'Once materials are Approved, go to Formulation to check availability & launch a batch.')}</span>
        <button className="btn-primary" onClick={() => navigate('formulation')}>{L('المرحلة ٣: التركيبات والجاهزية ←', 'Stage 3: Formulation & Check →')}</button>
      </div>

      {/* Item Lots Modal (keeps main grouped products list intact) */}
      {itemLotsModal && (() => {
        const itemLots = lots.filter(l => (l.item_id && l.item_id === itemLotsModal.key) || (l.name || l.item_name) === itemLotsModal.itemName);
        return (
        <div className="modal-backdrop" onClick={() => setItemLotsModal(null)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 780 }}>
            <div className="modal-head">
              <div>
                <h3>{itemLotsModal.itemName} {itemLotsModal.itemCode ? `(${itemLotsModal.itemCode})` : ''}</h3>
                <div style={{ fontSize: 11.5, color: 'var(--stone-500)', marginTop: 2 }}>
                  {L(`لوتات الصنف المسجلة (${itemLots.length})`, `Recorded Item Lots (${itemLots.length})`)}
                </div>
              </div>
              <button type="button" onClick={() => setItemLotsModal(null)}>✕</button>
            </div>
            <div className="modal-body">
              {itemLots.length === 0 ? (
                <div style={{ textAlign: 'center', padding: '24px 12px', color: 'var(--stone-500)', fontSize: 13 }}>
                  {L('لا توجد لوتات مسجلة لهذا الصنف حالياً.', 'No lots recorded for this item yet.')}
                </div>
              ) : (
                <>
                  <div className="table-wrap modal-table-desktop">
                    <table>
                      <thead>
                        <tr>
                          <th>{L('رقم اللوط', 'Lot #')}</th>
                          <th>{L('الكمية', 'Qty')}</th>
                          <th>{L('المكان', 'Location')}</th>
                          <th>{L('الصلاحية', 'Expiry')}</th>
                          <th>{L('الحالة', 'Status')}</th>
                          <th>{L('إجراء', 'Actions')}</th>
                        </tr>
                      </thead>
                      <tbody>
                        {itemLots.map(l => (
                          <tr key={l.id}>
                            <td><strong>{l.lot || l.lot_number}</strong></td>
                            <td><strong>{Number(l.raw_qty ?? l.quantity ?? 0).toLocaleString()} {l.unit}</strong></td>
                            <td>{l.location || l.storage_location}</td>
                            <td style={{ whiteSpace: 'nowrap' }}>{l.expiry || l.expiry_date || '-'}</td>
                            <td><Status type={l.status === 'Approved' ? 'approved' : (l.status === 'Quarantine' ? 'warning' : 'danger')}>{l.status}</Status></td>
                            <td>
                              <div className="td-actions">
                                {l.status === 'Quarantine' && (
                                  <button className="btn-primary" style={{ padding: '4px 8px', fontSize: 11 }} onClick={() => changeLotStatus(l, 'Approved')}>{L('اعتماد', 'Approve')}</button>
                                )}
                                <button className="btn-ghost" style={{ padding: '4px 8px', fontSize: 11 }} onClick={() => openLotDetails(l)}>{L('السجل', 'Ledger')}</button>
                              </div>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>

                  <div className="modal-cards-mobile">
                    {itemLots.map(l => (
                      <div key={`m-${l.id}`} className="m-data-card">
                        <div className="m-data-head">
                          <div>
                            <div className="m-data-title">{l.lot || l.lot_number}</div>
                            <div className="m-data-sub">{l.supplier || l.supplier_name || itemLotsModal.itemName}</div>
                          </div>
                          <Status type={l.status === 'Approved' ? 'approved' : (l.status === 'Quarantine' ? 'warning' : 'danger')}>{l.status}</Status>
                        </div>
                        <div className="m-data-grid">
                          <div className="m-data-cell">
                            <span>{L('الكمية', 'Quantity')}</span>
                            <strong>{Number(l.raw_qty ?? l.quantity ?? 0).toLocaleString()} {l.unit}</strong>
                          </div>
                          <div className="m-data-cell">
                            <span>{L('المكان', 'Location')}</span>
                            <strong>{l.location || l.storage_location || '-'}</strong>
                          </div>
                          <div className="m-data-cell">
                            <span>{L('الصلاحية', 'Expiry')}</span>
                            <strong>{l.expiry || l.expiry_date || '-'}</strong>
                          </div>
                        </div>
                        <div className="m-data-actions">
                          {l.status === 'Quarantine' && (
                            <button className="btn-primary" style={{ fontSize: 12 }} onClick={() => changeLotStatus(l, 'Approved')}>✓ {L('اعتماد اللوط', 'Approve Lot')}</button>
                          )}
                          <button className="btn-ghost" style={{ fontSize: 12 }} onClick={() => openLotDetails(l)}>{L('السجل والحركات', 'View Ledger')}</button>
                        </div>
                      </div>
                    ))}
                  </div>
                </>
              )}
            </div>
          </div>
        </div>
        );
      })()}

      {/* Lot Details & Ledger Modal */}
      {detailLot && (
        <div className="modal-backdrop" onClick={() => setDetailLot(null)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 620 }}>
            <div className="modal-head">
              <h3>{detailLot.lot || detailLot.lot_number} — {detailLot.name || detailLot.item_name}</h3>
              <button onClick={() => setDetailLot(null)}>✕</button>
            </div>
            <div className="modal-body">
              <div className="form-row-3-eq" style={{ marginBottom: 14, fontSize: 12 }}>
                <div><strong>{L('الكمية:', 'Qty:')}</strong> {detailLot.raw_qty ?? detailLot.quantity} {detailLot.unit}</div>
                <div><strong>{L('المخزن:', 'Rack:')}</strong> {detailLot.location || detailLot.storage_location}</div>
                <div><strong>{L('المورد:', 'Supplier:')}</strong> {detailLot.supplier || detailLot.supplier_name || '-'}</div>
              </div>
              <h4 style={{ fontSize: 13, marginBottom: 8 }}>{L('سجل الحركات (Ledger)', 'Movement Ledger')}</h4>
              <div className="table-wrap modal-table-desktop">
                <table>
                  <thead>
                    <tr>
                      <th>{L('النوع', 'Type')}</th>
                      <th>{L('التغيير', 'Change')}</th>
                      <th>{L('الرصيد', 'Balance')}</th>
                      <th>{L('المستند', 'Document')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {!Array.isArray(ledger) || ledger.length === 0 ? (
                      <tr><td colSpan="4" style={{ textAlign: 'center', color: 'var(--slate-400)' }}>{L('لا توجد حركات مسجلة', 'No movements recorded')}</td></tr>
                    ) : ledger.map((m, idx) => (
                      <tr key={idx}>
                        <td>{m.action || m.transaction_type}</td>
                        <td style={{ color: Number(m.quantity_change || 0) >= 0 ? 'var(--emerald-dark)' : '#be123c', fontWeight: 700 }}>
                          {Number(m.quantity_change || 0) >= 0 ? '+' : ''}{m.quantity_change ?? '-'}
                        </td>
                        <td>{m.running_balance ?? '-'}</td>
                        <td>{m.document || m.source_document}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <div className="modal-cards-mobile">
                {!Array.isArray(ledger) || ledger.length === 0 ? (
                  <div style={{ textAlign: 'center', padding: 14, color: 'var(--stone-500)', fontSize: 12.5 }}>{L('لا توجد حركات مسجلة', 'No movements recorded')}</div>
                ) : ledger.map((m, idx) => (
                  <div key={`lm-${idx}`} className="m-data-card">
                    <div className="m-data-head">
                      <div>
                        <div className="m-data-title">{m.action || m.transaction_type}</div>
                        <div className="m-data-sub">{m.document || m.source_document || '-'}</div>
                      </div>
                      <strong style={{ color: Number(m.quantity_change || 0) >= 0 ? 'var(--emerald-dark)' : '#be123c', fontSize: 13.5, fontVariantNumeric: 'tabular-nums' }}>
                        {Number(m.quantity_change || 0) >= 0 ? '+' : ''}{m.quantity_change ?? '-'}
                      </strong>
                    </div>
                    <div className="m-data-grid cols-2">
                      <div className="m-data-cell">
                        <span>{L('الرصيد بعد الحركة', 'Running Balance')}</span>
                        <strong>{m.running_balance ?? '-'}</strong>
                      </div>
                      <div className="m-data-cell">
                        <span>{L('المستند المرجعي', 'Reference Doc')}</span>
                        <strong>{m.document || m.source_document || '-'}</strong>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Receive Lot Modal */}
      {showReceiptModal && (
        <div className="modal-backdrop" onClick={() => setShowReceiptModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 460 }}>
            <div className="modal-head">
              <h3>{L('استلام لوط مباشر للمخزن', 'Direct Lot Receipt')}</h3>
              <button onClick={() => setShowReceiptModal(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateReceipt} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <label>{L('الصنف', 'Item')}
                <select required value={receiptForm.item_id} onChange={e => setReceiptForm({ ...receiptForm, item_id: e.target.value })}>
                  <option value="">{L('اختر صنف...', 'Select item...')}</option>
                  {items.map(it => <option key={it.id} value={it.id}>{it.name} ({it.code})</option>)}
                </select>
              </label>
              <label>{L('رقم اللوط', 'Lot #')}<input placeholder="LOT-2026-01" value={receiptForm.lot_number} onChange={e => setReceiptForm({ ...receiptForm, lot_number: e.target.value })}/></label>
              <label>{L('الكمية', 'Quantity')}<input type="number" step="0.01" required value={receiptForm.quantity} onChange={e => setReceiptForm({ ...receiptForm, quantity: e.target.value })}/></label>
              <label>{L('مكان التخزين', 'Location')}<input value={receiptForm.storage_location} onChange={e => setReceiptForm({ ...receiptForm, storage_location: e.target.value })}/></label>
              <button type="submit" className="btn-primary">{L('حفظ في الحجر الصحي', 'Save to Quarantine')}</button>
            </form>
          </div>
        </div>
      )}

      {/* New Item Modal */}
      {showItemModal && (
        <div className="modal-backdrop" onClick={() => setShowItemModal(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 460 }}>
            <div className="modal-head">
              <h3>{L('إضافة صنف جديد', 'New Master Item')}</h3>
              <button onClick={() => setShowItemModal(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateItem} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <label>{L('الكود', 'Code')}<input required placeholder="RM-0099" value={itemForm.code} onChange={e => setItemForm({ ...itemForm, code: e.target.value })}/></label>
              <label>{L('الاسم', 'Name')}<input required value={itemForm.name} onChange={e => setItemForm({ ...itemForm, name: e.target.value })}/></label>
              <label>{L('النوع', 'Type')}
                <select value={itemForm.type} onChange={e => {
                  const t = e.target.value;
                  setItemForm({ ...itemForm, type: t, unit: t === 'packaging' ? 'pcs' : itemForm.unit });
                }}>
                  <option value="raw_material">{L('مادة خام', 'Raw Material')}</option>
                  <option value="packaging">{L('تعبئة وتغليف (علب / أكياس)', 'Packaging')}</option>
                  <option value="finished_good">{L('منتج تام', 'Finished Good')}</option>
                </select>
              </label>
              <label>{L('وحدة القياس', 'Unit of Measure')}
                <select value={itemForm.unit} onChange={e => setItemForm({ ...itemForm, unit: e.target.value })}>
                  <option value="kg">{L('كيلوجرام (kg)', 'Kilogram (kg)')}</option>
                  <option value="g">{L('جرام (g)', 'Gram (g)')}</option>
                  <option value="L">{L('لتر (L)', 'Liter (L)')}</option>
                  <option value="pcs">{L('قطعة / عبوة (pcs)', 'Piece / Unit (pcs)')}</option>
                  <option value="box">{L('كرتونة / صندوق (box)', 'Box / Carton (box)')}</option>
                </select>
              </label>
              <button type="submit" className="btn-primary">{L('حفظ الصنف', 'Save Item')}</button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
