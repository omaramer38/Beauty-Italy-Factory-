@verbatim
// Stage 1: Procurement & Goods Receipt (Multi-Line Invoices + Suppliers -> Receive to Quarantine)
function Procurement({ notify, navigate }) {
  const { L } = useLang();
  const [tab, setTab] = useState('invoices');
  const [invoices, setInvoices] = useState([]);
  const [suppliers, setSuppliers] = useState([]);
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [detailInv, setDetailInv] = useState(null);
  const [showNewInv, setShowNewInv] = useState(false);
  const [showNewSup, setShowNewSup] = useState(false);
  const [justReceived, setJustReceived] = useState(null);

  const [invForm, setInvForm] = useState({
    supplier_id: '',
    invoice_number: '',
    invoice_date: new Date().toISOString().slice(0, 10),
    tax_percent: 14,
    items: [{ item_id: '', quantity: 100, unit_price: 15 }],
  });
  const [supForm, setSupForm] = useState({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    materials_supplied: 'Raw Materials',
    payment_terms: 'Net 30 Days',
  });
  const [submitting, setSubmitting] = useState(false);

  const loadAll = async () => {
    setLoading(true);
    try {
      const [invRes, supRes, itemRes] = await Promise.all([
        fetch('/api/v1/invoices').then(r => r.json()),
        fetch('/api/v1/suppliers').then(r => r.json()),
        fetch('/api/v1/items').then(r => r.json()),
      ]);
      setInvoices(Array.isArray(invRes) ? invRes : (invRes.invoices || []));
      setSuppliers(Array.isArray(supRes) ? supRes : (supRes.suppliers || []));
      setItems(Array.isArray(itemRes) ? itemRes : (itemRes.items || []));
    } catch (e) {}
    setLoading(false);
  };

  useEffect(() => { loadAll(); }, []);

  const handleReceive = async (inv) => {
    try {
      const { ok, data, errorMsg } = await apiJson(`/api/v1/invoices/${inv.id}/receive`, {
        method: 'POST',
        body: JSON.stringify({}),
      });
      if (!ok) {
        notify(errorMsg || L('فشل الاستلام', 'Receipt failed'));
        return;
      }
      setJustReceived(data);
      notify(L(`تم استلام الفاتورة ${inv.invoice_number} وإدخال اللوتات في الحجر الصحي`, `Invoice ${inv.invoice_number} received into Quarantine`));
      loadAll();
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
  };

  const handleCreateInvoice = async (e, receiveNow = false) => {
    if (e && e.preventDefault) e.preventDefault();
    if (submitting) return;
    const validLines = (invForm.items || []).filter(it => it.item_id && Number(it.quantity) > 0);
    if (!invForm.supplier_id || validLines.length === 0) {
      notify(L('اختر المورد وصنف واحد على الأقل', 'Select supplier and at least one item'));
      return;
    }
    setSubmitting(true);
    try {
      const payload = {
        ...invForm,
        tax_percent: Number(invForm.tax_percent || 0),
        invoice_date: invForm.invoice_date || new Date().toISOString().slice(0, 10),
        items: validLines.map(it => ({
          item_id: Number(it.item_id),
          quantity: Number(it.quantity),
          unit_price: Number(it.unit_price),
        })),
      };
      const { ok, data, errorMsg } = await apiJson('/api/v1/invoices', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      if (!ok) {
        notify(errorMsg || L('خطأ في إنشاء الفاتورة', 'Failed'));
        return;
      }
      if (receiveNow && data?.invoice?.id) {
        const rec = await apiJson(`/api/v1/invoices/${data.invoice.id}/receive`, {
          method: 'POST',
          body: JSON.stringify({}),
        });
        if (rec.ok) {
          setJustReceived(rec.data);
          notify(L(`تم حفظ الفاتورة ${data.invoice.invoice_number} واستلام اللوتات في الحجر الصحي!`, `Invoice saved & lots received into Quarantine!`));
        } else {
          notify(rec.errorMsg || L('تم حفظ الفاتورة، لكن تعذر الاستلام التلقائي', 'Invoice saved, auto-receive failed'));
        }
      } else {
        notify(L('تم إنشاء فاتورة الشراء بنجاح', 'Purchase invoice created'));
      }
      setShowNewInv(false);
      setInvForm({ supplier_id: '', invoice_number: '', invoice_date: new Date().toISOString().slice(0, 10), tax_percent: 14, items: [{ item_id: '', quantity: 100, unit_price: 15 }] });
      loadAll();
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    } finally {
      setSubmitting(false);
    }
  };

  const handleCreateSupplier = async (e) => {
    e.preventDefault();
    if (submitting) return;
    setSubmitting(true);
    try {
      const { ok, errorMsg } = await apiJson('/api/v1/suppliers', {
        method: 'POST',
        body: JSON.stringify(supForm),
      });
      if (!ok) {
        notify(errorMsg || L('خطأ في إضافة المورد', 'Failed'));
        return;
      }
      notify(L('تم إضافة المورد بنجاح', 'Supplier added'));
      setShowNewSup(false);
      setSupForm({ name: '', contact_person: '', phone: '', email: '', materials_supplied: 'Raw Materials', payment_terms: 'Net 30 Days' });
      loadAll();
    } catch (err) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) return <Loader text={L('جاري تحميل المشتريات...', 'Loading procurement...')}/>;

  const invSubtotal = (invForm.items || []).reduce((s, it) => s + (Number(it.quantity || 0) * Number(it.unit_price || 0)), 0);
  const invTax = Math.round(invSubtotal * (Number(invForm.tax_percent || 0) / 100) * 100) / 100;
  const invTotal = Math.round((invSubtotal + invTax) * 100) / 100;

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المرحلة ١ من ٦', 'STAGE 1 OF 6')}</span>
          <h1>{L('المشتريات واستلام الخامات', 'Procurement & Goods Receipt')}</h1>
          <p>{L('استلم فواتير الموردين لتتحول تلقائياً إلى لوتات في الحجر الصحي بالمخزن.', 'Receive supplier invoices to automatically generate Quarantine lots in Inventory.')}</p>
        </div>
        <div className="head-actions">
          <button className={`btn-ghost ${tab === 'invoices' ? 'active' : ''}`} onClick={() => setTab('invoices')}>{L('فواتير الشراء', 'Invoices')} ({invoices.length})</button>
          <button className={`btn-ghost ${tab === 'suppliers' ? 'active' : ''}`} onClick={() => setTab('suppliers')}>{L('الموردون', 'Suppliers')} ({suppliers.length})</button>
          {tab === 'invoices'
            ? <button className="btn-primary" onClick={() => setShowNewInv(true)}>+ {L('فاتورة شراء', 'New Invoice')}</button>
            : <button className="btn-primary" onClick={() => setShowNewSup(true)}>+ {L('إضافة مورد', 'Add Supplier')}</button>}
        </div>
      </div>

      <CycleBar currentPage="procurement" navigate={navigate}/>

      {justReceived && (
        <div className="shortage-banner ok" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10 }}>
          <div>
            <strong>✓ {L('تم الاستلام بنجاح في الحجر الصحي:', 'Received into Quarantine:')}</strong>{' '}
            {(justReceived.created_lots || []).map(l => `${l.lot_number} (${l.item_name}: ${l.quantity} ${l.unit})`).join(' · ')}
          </div>
          <button className="btn-primary" onClick={() => navigate('inventory')}>{L('التالي: فحص واعتماد اللوتات ←', 'Next: Approve Lots in Inventory →')}</button>
        </div>
      )}

      {tab === 'invoices' ? (
        <div className="card card-pad">
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('رقم الفاتورة', 'Invoice #')}</th>
                  <th>{L('المورد', 'Supplier')}</th>
                  <th>{L('التاريخ', 'Date')}</th>
                  <th>{L('عدد الأصناف', 'Lines')}</th>
                  <th>{L('الإجمالي', 'Total')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                  <th>{L('الإجراءات', 'Actions')}</th>
                </tr>
              </thead>
              <tbody>
                {invoices.map(inv => (
                  <tr key={inv.id}>
                    <td><strong>{inv.invoice_number}</strong></td>
                    <td>{inv.supplier_name}</td>
                    <td>{inv.invoice_date || '-'}</td>
                    <td><span className="badge badge-neutral">{inv.items_count ?? (inv.items?.length || 0)}</span></td>
                    <td><strong>€{Number(inv.total_amount || 0).toLocaleString()}</strong></td>
                    <td><Status type={inv.status === 'Received' || inv.status === 'Paid' ? 'approved' : 'warning'}>{inv.status}</Status></td>
                    <td>
                      <div className="td-actions">
                        <button className="btn-ghost" onClick={() => setDetailInv(inv)}>📄 {L('عرض / طباعة الفاتورة', 'Invoice / PDF')}</button>
                        {inv.status !== 'Received' && inv.status !== 'Paid' && (
                          <button className="btn-primary" onClick={() => handleReceive(inv)}>{L('استلام للمخزن', 'Receive to Stock')}</button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      ) : (
        <div className="card card-pad">
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('الكود / المورد', 'Code / Supplier')}</th>
                  <th>{L('المواد الموردة', 'Materials Supplied')}</th>
                  <th>{L('جهة الاتصال', 'Contact')}</th>
                  <th>{L('الفواتير', 'POs')}</th>
                  <th>{L('إجمالي التعاملات', 'Total Billed')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                </tr>
              </thead>
              <tbody>
                {suppliers.map(s => (
                  <tr key={s.id}>
                    <td>
                      <strong>{s.name}</strong>
                      <div style={{ fontSize: 11, color: 'var(--stone-400)' }}><code>{s.code}</code> · {s.payment_terms || 'Net 30'}</div>
                    </td>
                    <td style={{ maxWidth: 280, fontSize: 12, color: 'var(--stone-600)' }}>{s.materials_supplied || '-'}</td>
                    <td style={{ fontSize: 12 }}>
                      <div>{s.contact_person || '-'}</div>
                      <div style={{ color: 'var(--stone-400)' }}>{s.phone || s.email || ''}</div>
                    </td>
                    <td><span className="badge badge-neutral">{s.invoices_count ?? 0}</span></td>
                    <td><strong>€{Number(s.total_billed || 0).toLocaleString()}</strong></td>
                    <td><Status type={s.status === 'Active' ? 'approved' : (s.status === 'Suspended' ? 'danger' : 'warning')}>{s.status || 'Active'}</Status></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      <div className="handoff-bar">
        <span>{L('بعد استلام البضاعة، تنتقل للمخزن لاعتمادها قبل دخولها التصنيع.', 'After receiving goods, move to Inventory to approve Quarantine lots.')}</span>
        <button className="btn-primary" onClick={() => navigate('inventory')}>{L('المرحلة ٢: المخزون والفحص ←', 'Stage 2: Inventory & Lots →')}</button>
      </div>

      {/* Official Printable Purchase Invoice Modal */}
      {detailInv && (
        <div className="modal-backdrop" onClick={() => setDetailInv(null)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 880, width: '96vw' }}>
            <div className="modal-head">
              <h3>{detailInv.invoice_number} — {detailInv.supplier_name}</h3>
              <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                <button
                  type="button"
                  className="btn-ghost"
                  style={{ width: 'auto', padding: '0 12px', height: 32, fontSize: 12 }}
                  onClick={() => window.downloadInvoiceFile('purchase-invoice-sheet', `${detailInv.invoice_number}.html`)}
                >
                  ⬇ {L('حفظ ملف', 'Save File')}
                </button>
                <button
                  type="button"
                  className="btn-primary"
                  style={{ width: 'auto', padding: '0 14px', height: 32, fontSize: 12 }}
                  onClick={() => window.downloadReportPdf('purchase-invoice-sheet', `${detailInv.invoice_number}.pdf`, true)}
                >
                  🖨️ {L('طباعة / حفظ PDF', 'Print / Save PDF')}
                </button>
                <button type="button" onClick={() => setDetailInv(null)}>✕</button>
              </div>
            </div>
            <div className="modal-body" style={{ maxHeight: '80vh', overflowY: 'auto', background: 'var(--stone-100)' }}>
              <OfficialInvoiceSheet
                sheetId="purchase-invoice-sheet"
                mode="purchase"
                docNumber={detailInv.invoice_number}
                docDate={detailInv.invoice_date}
                dueDate={detailInv.due_date}
                status={detailInv.status}
                party={{
                  name: detailInv.supplier_name,
                  code: detailInv.supplier_code,
                  contact: detailInv.supplier_contact,
                  phone: detailInv.supplier_phone,
                  email: detailInv.supplier_email,
                  address: detailInv.supplier_address,
                  taxNumber: detailInv.supplier_tax_number,
                  paymentTerms: detailInv.supplier_payment_terms || 'Net 30 Days',
                }}
                items={(detailInv.items || []).map(it => ({
                  name: it.item_name,
                  code: it.item_code,
                  orderedQty: it.quantity,
                  fulfilledQty: it.received_status ? it.quantity : 0,
                  unit: it.unit,
                  unitPrice: it.unit_price,
                  totalPrice: it.total_price,
                }))}
                subtotal={detailInv.subtotal}
                taxPercent={detailInv.tax_percent}
                taxAmount={detailInv.tax_amount}
                totalAmount={detailInv.total_amount}
                currency={detailInv.currency || '€'}
                notes={detailInv.notes}
              />
            </div>
          </div>
        </div>
      )}

      {/* Multi-Line New Invoice Modal */}
      {showNewInv && (
        <div className="modal-backdrop" onClick={() => setShowNewInv(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 660, width: '95vw' }}>
            <div className="modal-head">
              <h3>{L('فاتورة شراء جديدة (متعددة الأصناف)', 'New Multi-Line Purchase Invoice')}</h3>
              <button onClick={() => setShowNewInv(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateInvoice} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12, maxHeight: '78vh', overflowY: 'auto' }}>
              <div className="form-row-3">
                <label>{L('المورد', 'Supplier')}
                  <select required value={invForm.supplier_id} onChange={e => setInvForm({ ...invForm, supplier_id: e.target.value })}>
                    <option value="">{L('اختر مورد...', 'Select supplier...')}</option>
                    {suppliers.filter(s => s.status !== 'Suspended').map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                  </select>
                </label>
                <label>{L('رقم الفاتورة (اختياري)', 'Invoice # (optional)')}
                  <input placeholder="INV-2026-..." value={invForm.invoice_number} onChange={e => setInvForm({ ...invForm, invoice_number: e.target.value })}/>
                </label>
                <label>{L('الضريبة %', 'Tax %')}
                  <input type="number" min="0" max="100" step="0.5" value={invForm.tax_percent} onChange={e => setInvForm({ ...invForm, tax_percent: e.target.value })}/>
                </label>
              </div>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8 }}>
                <strong style={{ fontSize: 13 }}>{L('أصناف الفاتورة', 'Line Items')} ({invForm.items.length})</strong>
                <button
                  type="button"
                  className="btn-ghost"
                  style={{ height: 30, fontSize: 11.5 }}
                  onClick={() => setInvForm(f => ({ ...f, items: [...f.items, { item_id: '', quantity: 50, unit_price: 10 }] }))}
                >
                  + {L('إضافة صنف آخر', 'Add Line Item')}
                </button>
              </div>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                {invForm.items.map((row, idx) => (
                  <div key={idx} className="form-row-line" style={{ padding: 10, background: 'var(--stone-50)', borderRadius: 9, border: '1px solid var(--stone-200)' }}>
                    <label style={{ fontSize: 11 }}>{L('المادة / الصنف', 'Material')}
                      <select required value={row.item_id} onChange={e => {
                        const val = e.target.value;
                        const found = items.find(x => String(x.id) === String(val));
                        const next = [...invForm.items];
                        next[idx] = { ...row, item_id: val, unit_price: found ? Number(found.cost_per_unit || row.unit_price) : row.unit_price };
                        setInvForm({ ...invForm, items: next });
                      }}>
                        <option value="">{L('اختر مادة...', 'Select item...')}</option>
                        {items.map(it => <option key={it.id} value={it.id}>{it.name} ({it.code})</option>)}
                      </select>
                    </label>
                    <label style={{ fontSize: 11 }}>{L('الكمية', 'Qty')}
                      <input type="number" step="0.01" min="0.01" required value={row.quantity} onChange={e => {
                        const next = [...invForm.items];
                        next[idx] = { ...row, quantity: e.target.value };
                        setInvForm({ ...invForm, items: next });
                      }}/>
                    </label>
                    <label style={{ fontSize: 11 }}>{L('السعر (€)', 'Price (€)')}
                      <input type="number" step="0.01" min="0" required value={row.unit_price} onChange={e => {
                        const next = [...invForm.items];
                        next[idx] = { ...row, unit_price: e.target.value };
                        setInvForm({ ...invForm, items: next });
                      }}/>
                    </label>
                    <button
                      type="button"
                      className="btn-ghost"
                      disabled={invForm.items.length <= 1}
                      style={{ color: 'var(--rose-dark)', padding: '0 10px' }}
                      onClick={() => setInvForm(f => ({ ...f, items: f.items.filter((_, i) => i !== idx) }))}
                    >✕</button>
                  </div>
                ))}
              </div>

              <div style={{ padding: '10px 14px', background: 'var(--stone-50)', borderRadius: 9, border: '1px solid var(--stone-200)', fontSize: 12, display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 10 }}>
                <span>{L('المجموع الفرعي:', 'Subtotal:')} <strong>€{invSubtotal.toLocaleString(undefined, { maximumFractionDigits: 2 })}</strong></span>
                <span>{L('الضريبة:', 'Tax:')} <strong>€{invTax.toLocaleString(undefined, { maximumFractionDigits: 2 })}</strong></span>
                <span>{L('الإجمالي النهائي:', 'Total:')} <strong style={{ color: 'var(--gold-dark)' }}>€{invTotal.toLocaleString(undefined, { maximumFractionDigits: 2 })}</strong></span>
              </div>

              <div className="form-row-2" style={{ gap: 8 }}>
                <button type="submit" disabled={submitting} className="btn-ghost">{L('حفظ الفاتورة فقط', 'Save Invoice Only')}</button>
                <button type="button" disabled={submitting} className="btn-primary" onClick={() => handleCreateInvoice(null, true)}>{L('حفظ واستلام للمخزن ✓', 'Save & Receive to Stock ✓')}</button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* New Supplier Modal */}
      {showNewSup && (
        <div className="modal-backdrop" onClick={() => setShowNewSup(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 480 }}>
            <div className="modal-head">
              <h3>{L('إضافة مورد جديد', 'Register Qualified Supplier')}</h3>
              <button onClick={() => setShowNewSup(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateSupplier} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <label>{L('اسم الشركة / المورد', 'Supplier Name')}<input required value={supForm.name} onChange={e => setSupForm({ ...supForm, name: e.target.value })}/></label>
              <div className="form-row-2">
                <label>{L('مسؤول التواصل', 'Contact Person')}<input value={supForm.contact_person} onChange={e => setSupForm({ ...supForm, contact_person: e.target.value })}/></label>
                <label>{L('الهاتف', 'Phone')}<input value={supForm.phone} onChange={e => setSupForm({ ...supForm, phone: e.target.value })}/></label>
              </div>
              <label>{L('البريد الإلكتروني', 'Email')}<input type="email" value={supForm.email} onChange={e => setSupForm({ ...supForm, email: e.target.value })}/></label>
              <label>{L('المواد الموردة', 'Materials Supplied')}<input value={supForm.materials_supplied} onChange={e => setSupForm({ ...supForm, materials_supplied: e.target.value })}/></label>
              <button type="submit" disabled={submitting} className="btn-primary">{L('حفظ المورد', 'Save Supplier')}</button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
