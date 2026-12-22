@verbatim
// Stage 6: Clients & Private-Label Brands, Sales Orders, Partial/Full Dispatch, Official Invoices & Lot Traceability
function Traceability({ notify, navigate, onOpenScanner }) {
  const { L } = useLang();
  const [tab, setTab] = useState('sales'); // sales | clients | trace
  const [salesData, setSalesData] = useState(null);
  const [traceData, setTraceData] = useState(null);
  const [lotQuery, setLotQuery] = useState('FG-250415-A');
  const [loading, setLoading] = useState(true);

  const [orderFilter, setOrderFilter] = useState('all');
  const [orderSearch, setOrderSearch] = useState('');
  const [page, setPage] = useState(1);
  const pageSize = 8;

  const [showNewOrder, setShowNewOrder] = useState(false);
  const [showNewClient, setShowNewClient] = useState(false);
  const [invoiceOrder, setInvoiceOrder] = useState(null);
  const [dispatchOrder, setDispatchOrder] = useState(null);
  const [dispatchQty, setDispatchQty] = useState('');
  const [collectOrder, setCollectOrder] = useState(null);
  const [collectAmt, setCollectAmt] = useState('');

  const [clientForm, setClientForm] = useState({
    name: '',
    brand_name: '',
    customer_type: 'Private Label Brand',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    tax_number: '',
    payment_terms: 'Net 30 Days',
  });

  const [orderForm, setOrderForm] = useState({
    customer_id: '',
    customer_name: '',
    brand_name: '',
    product_name: '',
    quantity: 200,
    unit_price: 25,
    tax_percent: 14,
    payment_mode: 'deposit',
    deposit_percent: 30,
    paid_amount: 1710,
    due_date: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
    notes: '',
  });

  const loadSales = async () => {
    setLoading(true);
    try {
      const res = await fetch('/api/v1/sales-orders').then(r => r.json());
      setSalesData(res);
      setOrderForm(f => ({
        ...f,
        product_name: f.product_name || (res.products?.[0]?.product_name || ''),
        customer_id: f.customer_id || (res.customers?.[0]?.id ? String(res.customers[0].id) : ''),
      }));
    } catch (e) {}
    setLoading(false);
  };

  const loadTrace = async (q) => {
    try {
      const res = await fetch(`/api/v1/traceability/${encodeURIComponent(q || lotQuery)}`).then(r => r.json());
      setTraceData(res);
    } catch (e) {}
  };

  useEffect(() => { loadSales(); loadTrace(lotQuery); }, []);
  useEffect(() => { setPage(1); }, [orderFilter, orderSearch]);

  const recalcPayment = (qty, price, taxPct, mode, pct) => {
    const sub = Number(qty || 0) * Number(price || 0);
    const total = Math.round((sub + (sub * Number(taxPct || 0) / 100)) * 100) / 100;
    if (mode === 'full') return total;
    if (mode === 'deferred') return 0;
    return Math.round((total * (Number(pct || 0) / 100)) * 100) / 100;
  };

  const handleCreateClient = async (e) => {
    e.preventDefault();
    const { ok, data: json, errorMsg } = await apiJson('/api/v1/customers', {
      method: 'POST',
      body: JSON.stringify(clientForm),
    });
    if (!ok) { notify(errorMsg || L('فشل إضافة العميل', 'Failed')); return; }
    notify(L(`تم تسجيل العميل والبراند "${json.customer?.name}" بنجاح`, 'Client / Brand registered'));
    setShowNewClient(false);
    setClientForm({ name: '', brand_name: '', customer_type: 'Private Label Brand', contact_person: '', phone: '', email: '', address: '', tax_number: '', payment_terms: 'Net 30 Days' });
    if (json.customer?.id) {
      setOrderForm(f => ({ ...f, customer_id: String(json.customer.id) }));
    }
    loadSales();
  };

  const handleCreateOrder = async (e) => {
    e.preventDefault();
    const sub = Number(orderForm.quantity || 0) * Number(orderForm.unit_price || 0);
    const total = Math.round((sub + (sub * Number(orderForm.tax_percent || 0) / 100)) * 100) / 100;
    const paid = orderForm.payment_mode === 'full'
      ? total
      : (orderForm.payment_mode === 'deferred' ? 0 : Math.min(total, Number(orderForm.paid_amount || 0)));

    const payload = {
      product_name: orderForm.product_name,
      quantity: Number(orderForm.quantity),
      unit_price: Number(orderForm.unit_price),
      tax_percent: Number(orderForm.tax_percent || 0),
      paid_amount: paid,
      due_date: orderForm.due_date || null,
      notes: orderForm.notes,
    };
    if (orderForm.customer_id) {
      payload.customer_id = Number(orderForm.customer_id);
    } else {
      payload.customer_name = orderForm.customer_name;
      payload.brand_name = orderForm.brand_name;
    }

    const { ok, data: json, errorMsg } = await apiJson('/api/v1/sales-orders', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    if (!ok) { notify(errorMsg || L('فشل إنشاء الطلب', 'Failed')); return; }
    notify(L(`تم تسجيل طلب البيع ${json.order_number}`, `Sales order ${json.order_number} created`));
    setShowNewOrder(false);
    setOrderForm(f => ({ ...f, customer_name: '', brand_name: '', notes: '' }));
    loadSales();
  };

  const openDispatchModal = (order) => {
    const rem = Math.max(0, Number(order.remaining_qty ?? (Number(order.quantity) - Number(order.dispatched_qty || 0))));
    const st = (salesData?.finishedStock || []).find(x => x.product_name === order.product_name);
    const avail = Number(st?.available_qty || 0);
    const suggested = avail > 0 ? Math.min(rem, avail) : rem;
    setDispatchOrder(order);
    setDispatchQty(String(suggested));
  };

  const handleDispatchSubmit = async (e) => {
    e.preventDefault();
    if (!dispatchOrder) return;
    const { ok, data: json, errorMsg } = await apiJson(`/api/v1/sales-orders/${dispatchOrder.id}/dispatch`, {
      method: 'POST',
      body: JSON.stringify({ dispatch_qty: Number(dispatchQty) }),
    });
    if (!ok) {
      notify(errorMsg || L('لا يوجد رصيد منتج تام كافي', 'Insufficient finished stock'));
      return;
    }
    notify(L(`تم تسليم ${dispatchQty} ${dispatchOrder.unit} من اللوط ${json.lot_number}`, `Dispatched ${dispatchQty} from ${json.lot_number}`));
    setDispatchOrder(null);
    loadSales();
  };

  const handleCollectPayment = async (e) => {
    e.preventDefault();
    if (!collectOrder) return;
    const { ok, errorMsg } = await apiJson(`/api/v1/sales-orders/${collectOrder.id}/collect`, {
      method: 'POST',
      body: JSON.stringify({ amount: Number(collectAmt) }),
    });
    if (!ok) { notify(errorMsg || L('فشل تسجيل الدفعة', 'Failed')); return; }
    notify(L(`تم تحصيل €${Number(collectAmt).toLocaleString()} للطلب ${collectOrder.order_number}`, `Collected €${collectAmt}`));
    setCollectOrder(null);
    setCollectAmt('');
    loadSales();
  };

  const handleRecallHold = async () => {
    const { ok, errorMsg } = await apiJson('/api/v1/traceability/recall-hold', {
      method: 'POST',
      body: JSON.stringify({ lotNumber: lotQuery, reason: 'Manual QA Traceability Hold' }),
    });
    if (!ok) { notify(errorMsg || L('فشل تفعيل الحجز', 'Failed')); return; }
    notify(L(`تم تفعيل حجز الاستدعاء على ${lotQuery}`, `Recall hold activated on ${lotQuery}`));
    loadTrace(lotQuery);
  };

  if (loading || !salesData) return <Loader text={L('جاري تحميل المبيعات والعملاء والتتبع...', 'Loading clients, sales & traceability...')}/>;

  const orders = salesData.orders || [];
  const customers = salesData.customers || [];
  const finishedStock = salesData.finishedStock || [];
  const finishedLots = salesData.finishedLots || [];
  const demand = salesData.demandRanking || [];

  const totalSalesVal = orders.reduce((s, o) => s + Number(o.total_amount || 0), 0);
  const totalCollectedVal = orders.reduce((s, o) => s + Number(o.paid_amount || 0), 0);
  const totalRemainingVal = Math.max(0, totalSalesVal - totalCollectedVal);
  const totalOrderedQty = orders.reduce((s, o) => s + Number(o.quantity || 0), 0);
  const totalDispatchedQty = orders.reduce((s, o) => s + Number(o.dispatched_qty ?? (o.status === 'Dispatched' ? o.quantity : 0)), 0);

  const filteredOrders = orders.filter(o => {
    const q = orderSearch.toLowerCase();
    const matchSearch = !q || `${o.order_number} ${o.customer_name} ${o.brand_name || ''} ${o.product_name}`.toLowerCase().includes(q);
    if (!matchSearch) return false;
    const remaining = Math.max(0, Number(o.total_amount || 0) - Number(o.paid_amount || 0));
    if (orderFilter === 'pending') return o.status === 'Pending' || o.status === 'Partially Dispatched';
    if (orderFilter === 'dispatched') return o.status === 'Dispatched';
    if (orderFilter === 'unpaid') return remaining > 0.01;
    return true;
  });

  const totalPages = Math.max(1, Math.ceil(filteredOrders.length / pageSize));
  const safePage = Math.min(page, totalPages);
  const pagedOrders = filteredOrders.slice((safePage - 1) * pageSize, safePage * pageSize);

  const modalSub = Math.round(Number(orderForm.quantity || 0) * Number(orderForm.unit_price || 0) * 100) / 100;
  const modalTax = Math.round((modalSub * Number(orderForm.tax_percent || 0) / 100) * 100) / 100;
  const modalTotal = Math.round((modalSub + modalTax) * 100) / 100;
  const modalPaid = orderForm.payment_mode === 'full' ? modalTotal : (orderForm.payment_mode === 'deferred' ? 0 : Math.min(modalTotal, Number(orderForm.paid_amount || 0)));
  const modalRemaining = Math.max(0, Math.round((modalTotal - modalPaid) * 100) / 100);

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المرحلة ٦ من ٦ · التصنيع للغير والمبيعات', 'STAGE 6 OF 6 · BRAND CLIENTS & DISPATCH')}</span>
          <h1>{L('العملاء والبراندات والفواتير والتتبع', 'Brands, Sales Invoices & Traceability')}</h1>
          <p>{L('إدارة براندات المصنع، متابعة المطلوب والمُسلّم والمتبقي لكل عميل، وإصدار فواتير PDF رسمية باللوجو.', 'Track private-label clients, ordered vs delivered quantities, issue official logo invoices, and trace lots.')}</p>
        </div>
        <div className="head-actions">
          <button className={`btn-ghost ${tab === 'sales' ? 'active' : ''}`} onClick={() => setTab('sales')}>{L('الطلبيات والفواتير', 'Orders & Invoices')} ({orders.length})</button>
          <button className={`btn-ghost ${tab === 'clients' ? 'active' : ''}`} onClick={() => setTab('clients')}>{L('العملاء والبراندات', 'Clients & Brands')} ({customers.length})</button>
          <button className={`btn-ghost ${tab === 'trace' ? 'active' : ''}`} onClick={() => setTab('trace')}>{L('شجرة التتبع', 'Genealogy Tree')}</button>
          <button className="btn-ghost" onClick={() => setShowNewClient(true)}>+ {L('عميل / براند', 'New Brand')}</button>
          <button className="btn-primary" onClick={() => setShowNewOrder(true)}>+ {L('طلبية تصنيع / بيع', 'New Order')}</button>
        </div>
      </div>

      <CycleBar currentPage="trace" navigate={navigate}/>

      {tab === 'clients' ? (
        <div className="card card-pad">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 14, flexWrap: 'wrap', gap: 10 }}>
            <div>
              <h3 style={{ fontSize: 15, fontWeight: 800 }}>{L('سجل عملاء المصنع والبراندات (Private Label & Retail)', 'Factory Clients & Private-Label Brands Ledger')}</h3>
              <span style={{ fontSize: 12, color: 'var(--stone-500)' }}>{L('يعرض إجمالي الكميات المطلوبة، المستلمة فعلياً، المتبقية، والحساب المالي لكل عميل.', 'Live summary of ordered, delivered, remaining quantities, and receivables per brand.')}</span>
            </div>
            <button className="btn-primary" onClick={() => setShowNewClient(true)}>+ {L('إضافة عميل / براند جديد', 'Add Brand / Client')}</button>
          </div>

          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('العميل / البراند', 'Client & Brand')}</th>
                  <th>{L('النوع والتواصل', 'Type & Contact')}</th>
                  <th>{L('الطلبيات', 'Orders')}</th>
                  <th>{L('إجمالي المطلوب', 'Ordered Qty')}</th>
                  <th>{L('تم استلامه', 'Delivered')}</th>
                  <th>{L('المتبقي', 'Remaining')}</th>
                  <th>{L('إجمالي الفواتير', 'Billed')}</th>
                  <th>{L('المدفوع / المتبقي', 'Paid / Due')}</th>
                  <th>{L('إجراء', 'Actions')}</th>
                </tr>
              </thead>
              <tbody>
                {customers.length === 0 ? (
                  <tr><td colSpan="9" style={{ textAlign: 'center', color: 'var(--stone-400)', padding: 24 }}>{L('لا يوجد عملاء مسجلون بعد', 'No clients recorded yet')}</td></tr>
                ) : customers.map(c => (
                  <tr key={c.id}>
                    <td>
                      <strong>{c.name}</strong>
                      {c.brand_name && <div style={{ fontSize: 11, color: 'var(--emerald-dark)', fontWeight: 700 }}>{c.brand_name}</div>}
                      <div style={{ fontSize: 10.5, color: 'var(--stone-400)' }}><code>{c.code}</code></div>
                    </td>
                    <td style={{ fontSize: 12 }}>
                      <span className="badge badge-neutral">{c.customer_type}</span>
                      <div style={{ color: 'var(--stone-500)', marginTop: 3 }}>{c.contact_person || '-'} · {c.phone || ''}</div>
                    </td>
                    <td><span className="badge">{c.orders_count}</span></td>
                    <td><strong>{Number(c.total_ordered_qty).toLocaleString()}</strong></td>
                    <td style={{ color: 'var(--emerald-dark)', fontWeight: 700 }}>{Number(c.total_dispatched_qty).toLocaleString()}</td>
                    <td style={{ color: c.remaining_qty > 0 ? 'var(--amber-dark)' : 'var(--stone-400)', fontWeight: c.remaining_qty > 0 ? 700 : 400 }}>{Number(c.remaining_qty).toLocaleString()}</td>
                    <td><strong>€{Number(c.total_billed).toLocaleString()}</strong></td>
                    <td style={{ fontSize: 12 }}>
                      <div style={{ color: 'var(--emerald-dark)', fontWeight: 700 }}>€{Number(c.total_paid).toLocaleString()}</div>
                      {c.balance_due > 0 && <div style={{ color: 'var(--rose-dark)', fontWeight: 700 }}>{L('باقي:', 'Due:')} €{Number(c.balance_due).toLocaleString()}</div>}
                    </td>
                    <td>
                      <button
                        className="btn-ghost"
                        style={{ height: 30, fontSize: 11 }}
                        onClick={() => { setOrderSearch(c.name); setTab('sales'); }}
                      >
                        {L('عرض طلبياته', 'View Orders')}
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      ) : tab === 'sales' ? (
        <>
          {/* Financial & Volume KPIs */}
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(175px, 1fr))', gap: 12, marginBottom: 16 }}>
            <div className="card" style={{ padding: '14px 16px' }}>
              <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('إجمالي المبيعات', 'Total Billed')}</div>
              <div style={{ fontSize: 20, fontWeight: 800, marginTop: 4 }}>€{totalSalesVal.toLocaleString()}</div>
            </div>
            <div className="card" style={{ padding: '14px 16px' }}>
              <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('إجمالي المحصّل (الكاش)', 'Collected')}</div>
              <div style={{ fontSize: 20, fontWeight: 800, color: 'var(--emerald-dark)', marginTop: 4 }}>€{totalCollectedVal.toLocaleString()}</div>
            </div>
            <div className="card" style={{ padding: '14px 16px' }}>
              <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('المديونية عند العملاء', 'Receivables')}</div>
              <div style={{ fontSize: 20, fontWeight: 800, color: totalRemainingVal > 0 ? 'var(--rose-dark)' : 'var(--stone-400)', marginTop: 4 }}>€{totalRemainingVal.toLocaleString()}</div>
            </div>
            <div className="card" style={{ padding: '14px 16px' }}>
              <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('المُسلّم من إجمالي المطلوب', 'Delivered / Ordered')}</div>
              <div style={{ fontSize: 18, fontWeight: 800, color: 'var(--gold-dark)', marginTop: 4 }}>{totalDispatchedQty.toLocaleString()} / {totalOrderedQty.toLocaleString()}</div>
            </div>
          </div>

          {/* Finished Stock + Demand Summary */}
          <div className="erp-grid-equal" style={{ marginBottom: 16 }}>
            <div className="card card-pad">
              <h3 style={{ fontSize: 15, fontWeight: 800, marginBottom: 10 }}>{L('رصيد المنتج التام الجاهز للتسليم', 'Finished Goods Ready for Dispatch')}</h3>
              <div className="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>{L('المنتج', 'Product')}</th>
                      <th>{L('الكمية المتاحة', 'Available')}</th>
                      <th>{L('عدد اللوتات', 'Lots')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {finishedStock.length === 0 ? (
                      <tr><td colSpan="3" style={{ textAlign: 'center', color: 'var(--stone-400)' }}>{L('لا يوجد منتج تام — أفرج عن تشغيلة من الجودة', 'No finished stock yet')}</td></tr>
                    ) : finishedStock.map(s => (
                      <tr key={s.product_name}>
                        <td><strong>{s.product_name}</strong></td>
                        <td><strong style={{ color: 'var(--emerald-dark)' }}>{Number(s.available_qty).toLocaleString()} {s.unit || 'pcs'}</strong></td>
                        <td><span className="badge badge-neutral">{s.lot_count}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>

            <div className="card card-pad">
              <h3 style={{ fontSize: 15, fontWeight: 800, marginBottom: 10 }}>{L('ترتيب الطلب حسب المنتجات', 'Product Demand Ranking')}</h3>
              <div className="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>{L('المنتج', 'Product')}</th>
                      <th>{L('المطلوب', 'Demanded')}</th>
                      <th>{L('المُسلّم', 'Delivered')}</th>
                      <th>{L('الطلبات', 'Orders')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {demand.map((d, i) => (
                      <tr key={d.product_name}>
                        <td><strong>{d.product_name}</strong> {i === 0 ? '🔥' : ''}</td>
                        <td><strong>{Number(d.total_demanded).toLocaleString()}</strong></td>
                        <td style={{ color: 'var(--emerald-dark)', fontWeight: 700 }}>{Number(d.total_dispatched || 0).toLocaleString()}</td>
                        <td><span className="badge badge-neutral">{d.order_count}</span></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          {/* Sales Orders & Invoices Table */}
          <div className="card card-pad">
            <div className="filter-toolbar">
              <div className="filter-pills">
                {[
                  ['all', `${L('الكل', 'All')} (${orders.length})`],
                  ['pending', L('تحت التسليم / جزئي', 'Open / Partial')],
                  ['dispatched', L('مكتمل التسليم', 'Fully Dispatched')],
                  ['unpaid', L('عليه متبقي مالي', 'Has Balance')],
                ].map(([k, lbl]) => (
                  <button key={k} className={`btn-ghost ${orderFilter === k ? 'active' : ''}`} onClick={() => setOrderFilter(k)}>{lbl}</button>
                ))}
              </div>
              <input
                className="erp-input"
                placeholder={L('بحث بالعميل أو البراند أو المنتج أو رقم الطلب...', 'Search client, brand, product, order #...')}
                value={orderSearch}
                onChange={e => setOrderSearch(e.target.value)}
                style={{ minWidth: 250 }}
              />
            </div>

            <div className="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>{L('رقم الطلب', 'Order #')}</th>
                    <th>{L('العميل / البراند', 'Client / Brand')}</th>
                    <th>{L('المنتج', 'Product')}</th>
                    <th>{L('المطلوب / المُسلّم / الباقي', 'Ord / Del / Rem')}</th>
                    <th>{L('المالي (إجمالي / مدفوع)', 'Financials')}</th>
                    <th>{L('الحالة', 'Status')}</th>
                    <th>{L('إجراءات وفواتير', 'Actions & Invoice')}</th>
                  </tr>
                </thead>
                <tbody>
                  {pagedOrders.map(o => {
                    const total = Number(o.total_amount || 0);
                    const paid = Number(o.paid_amount || 0);
                    const remMoney = Math.max(0, Math.round((total - paid) * 100) / 100);
                    const ordQty = Number(o.quantity || 0);
                    const delQty = Number(o.dispatched_qty ?? (o.status === 'Dispatched' ? ordQty : 0));
                    const remQty = Math.max(0, Math.round((ordQty - delQty) * 1000) / 1000);
                    const pct = ordQty > 0 ? Math.min(100, Math.round((delQty / ordQty) * 100)) : 0;

                    return (
                    <tr key={o.id}>
                      <td><strong>{o.order_number}</strong></td>
                      <td>
                        <strong>{o.customer_name}</strong>
                        {o.brand_name && <div style={{ fontSize: 11, color: 'var(--emerald-dark)', fontWeight: 700 }}>{o.brand_name}</div>}
                      </td>
                      <td>{o.product_name}</td>
                      <td style={{ minWidth: 150 }}>
                        <div style={{ fontSize: 12 }}>
                          <strong>{ordQty.toLocaleString()}</strong> · <span style={{ color: 'var(--emerald-dark)', fontWeight: 700 }}>{delQty.toLocaleString()}</span> · <span style={{ color: remQty > 0 ? 'var(--amber-dark)' : 'var(--stone-400)', fontWeight: 700 }}>{remQty.toLocaleString()}</span> {o.unit}
                        </div>
                        <div style={{ height: 5, background: 'var(--stone-150)', borderRadius: 4, overflow: 'hidden', marginTop: 4 }}>
                          <div style={{ width: `${pct}%`, height: '100%', background: pct >= 100 ? 'var(--emerald)' : 'var(--gold)' }}/>
                        </div>
                      </td>
                      <td style={{ fontSize: 12 }}>
                        <div><strong>€{total.toLocaleString()}</strong></div>
                        <div style={{ color: 'var(--emerald-dark)' }}>{L('مدفوع:', 'Paid:')} €{paid.toLocaleString()}</div>
                        {remMoney > 0 && <div style={{ color: 'var(--rose-dark)', fontWeight: 700 }}>{L('باقي:', 'Due:')} €{remMoney.toLocaleString()}</div>}
                      </td>
                      <td>
                        <Status type={o.status === 'Dispatched' ? 'approved' : (o.status === 'Partially Dispatched' ? 'info' : 'warning')}>{o.status}</Status>
                        {o.lot_number && <div style={{ fontSize: 10, color: 'var(--stone-500)', marginTop: 2 }}>{o.lot_number}</div>}
                      </td>
                      <td>
                        <div className="td-actions">
                          <button className="btn-ghost" style={{ height: 30, padding: '0 9px', fontSize: 11 }} onClick={() => setInvoiceOrder(o)}>
                            📄 {L('الفاتورة PDF', 'Invoice')}
                          </button>
                          {remMoney > 0 && (
                            <button className="btn-ghost" style={{ height: 30, padding: '0 9px', fontSize: 11 }} onClick={() => { setCollectOrder(o); setCollectAmt(String(remMoney)); }}>
                              {L('تحصيل', 'Collect')}
                            </button>
                          )}
                          {o.status !== 'Dispatched' && o.status !== 'Cancelled' && (
                            <button className="btn-primary" style={{ height: 30, padding: '0 10px', fontSize: 11 }} onClick={() => openDispatchModal(o)}>
                              {L('صرف وتسليم', 'Dispatch')}
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            {totalPages > 1 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginTop: 14, paddingTop: 12, borderTop: '1px solid var(--border)', fontSize: 12 }}>
                <span style={{ color: 'var(--stone-500)' }}>{L(`صفحة ${safePage} من ${totalPages}`, `Page ${safePage} of ${totalPages}`)}</span>
                <div style={{ display: 'flex', gap: 6 }}>
                  <button className="btn-ghost" disabled={safePage <= 1} onClick={() => setPage(p => Math.max(1, p - 1))}>{L('← السابق', '← Prev')}</button>
                  <button className="btn-ghost" disabled={safePage >= totalPages} onClick={() => setPage(p => Math.min(totalPages, p + 1))}>{L('التالي →', 'Next →')}</button>
                </div>
              </div>
            )}
          </div>
        </>
      ) : (
        <div className="card card-pad">
          <div style={{ display: 'flex', gap: 10, marginBottom: 12, flexWrap: 'wrap' }}>
            <input className="erp-input" value={lotQuery} onChange={e => setLotQuery(e.target.value)} placeholder="FG-250415-A" style={{ flex: 1, minWidth: 200 }}/>
            <button className="btn-primary" onClick={() => loadTrace(lotQuery)}>{L('تتبع اللوط', 'Trace Lot')}</button>
            <button className="btn-ghost" onClick={onOpenScanner}><Icon name="qr" size={14}/>{L('مسح QR', 'Scan')}</button>
            <button className="btn-danger-outline" onClick={handleRecallHold}>{L('حجز استدعاء طارئ', 'Recall Hold')}</button>
          </div>
          {finishedLots.length > 0 && (
            <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', marginBottom: 14, alignItems: 'center', fontSize: 12 }}>
              <span style={{ color: 'var(--stone-500)' }}>{L('لوتات جاهزة للتتبع:', 'Quick trace lots:')}</span>
              {finishedLots.slice(0, 8).map(fg => (
                <button key={fg.lot_number} className={`btn-ghost ${lotQuery === fg.lot_number ? 'active' : ''}`} style={{ padding: '3px 10px', fontSize: 11, height: 'auto' }} onClick={() => { setLotQuery(fg.lot_number); loadTrace(fg.lot_number); }}>
                  {fg.lot_number} ({fg.product_name})
                </button>
              ))}
            </div>
          )}
          {traceData && (
            <>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 12, marginBottom: 14 }}>
                <div style={{ padding: 12, borderRadius: 8, background: 'var(--stone-50)', border: '1px solid var(--border)' }}>
                  <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('١. المورد والفاتورة', '1. Supplier & PO')}</div>
                  <strong style={{ fontSize: 13 }}>{traceData.supplier?.name || traceData.supplier_name || 'N/A'}</strong>
                  <div style={{ fontSize: 12 }}>{traceData.supplier?.po || traceData.supplier_po || '-'}</div>
                </div>
                <div style={{ padding: 12, borderRadius: 8, background: 'var(--stone-50)', border: '1px solid var(--border)' }}>
                  <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('٢. الخامات المستخدمة', '2. Raw Materials')}</div>
                  <div style={{ fontSize: 13, fontWeight: 700 }}>{(traceData.rawMaterials || traceData.raw_materials || []).length} {L('مكونات متتبعة', 'traced lots')}</div>
                </div>
                <div style={{ padding: 12, borderRadius: 8, background: 'var(--stone-50)', border: '1px solid var(--border)' }}>
                  <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('٣. تشغيلة التصنيع', '3. Production Batch')}</div>
                  <strong style={{ fontSize: 13 }}>{traceData.production?.batch || traceData.bulk_batch || lotQuery}</strong>
                  {traceData.productName && <div style={{ fontSize: 12, color: 'var(--stone-500)' }}>{traceData.productName}</div>}
                </div>
                <div style={{ padding: 12, borderRadius: 8, background: 'var(--stone-50)', border: '1px solid var(--border)' }}>
                  <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>{L('٤. تسليمات العملاء', '4. Customer Deliveries')}</div>
                  <div style={{ fontSize: 13, fontWeight: 700 }}>{(traceData.deliveries || traceData.customer_deliveries || []).length} {L('شحنات', 'shipments')}</div>
                </div>
              </div>

              {(traceData.rawMaterials || []).length > 0 && (
                <div className="table-wrap" style={{ marginBottom: 14 }}>
                  <table>
                    <thead>
                      <tr>
                        <th>{L('لوت الخامة', 'Raw Lot')}</th>
                        <th>{L('المادة الخام', 'Material')}</th>
                        <th>{L('الكمية المسحوبة', 'Qty Used')}</th>
                        <th>{L('المورد', 'Supplier')}</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(traceData.rawMaterials || []).map((r, i) => (
                        <tr key={i}>
                          <td><code>{r.lot}</code></td>
                          <td><strong>{r.name}</strong></td>
                          <td>{r.qty}</td>
                          <td>{r.supplier || '-'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}

              {(traceData.deliveries || []).length > 0 && (
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>{L('إذن التسليم / الطلب', 'Order / Doc')}</th>
                        <th>{L('العميل', 'Customer')}</th>
                        <th>{L('الكمية', 'Qty')}</th>
                        <th>{L('الحالة', 'Status')}</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(traceData.deliveries || []).map((d, i) => (
                        <tr key={i}>
                          <td><strong>{d.doc}</strong></td>
                          <td>{d.customer}</td>
                          <td>{d.qty}</td>
                          <td><Status type="approved">{d.status}</Status></td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </>
          )}
        </div>
      )}

      {/* Official Printable Sales Invoice Modal (with Logo, QR, Brand & Partial/Full Delivery Details) */}
      {invoiceOrder && (
        <div className="modal-backdrop" onClick={() => setInvoiceOrder(null)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 880, width: '96vw' }}>
            <div className="modal-head">
              <h3>{invoiceOrder.order_number} — {invoiceOrder.customer_name}</h3>
              <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                <button
                  type="button"
                  className="btn-ghost"
                  style={{ width: 'auto', padding: '0 12px', height: 32, fontSize: 12 }}
                  onClick={() => window.downloadInvoiceFile('sales-invoice-sheet', `${invoiceOrder.order_number}.html`)}
                >
                  ⬇ {L('حفظ ملف', 'Save File')}
                </button>
                <button
                  type="button"
                  className="btn-primary"
                  style={{ width: 'auto', padding: '0 14px', height: 32, fontSize: 12 }}
                  onClick={() => window.downloadReportPdf('sales-invoice-sheet', `${invoiceOrder.order_number}.pdf`, true)}
                >
                  🖨️ {L('طباعة / حفظ PDF', 'Print / Save PDF')}
                </button>
                <button type="button" onClick={() => setInvoiceOrder(null)}>✕</button>
              </div>
            </div>
            <div className="modal-body" style={{ maxHeight: '80vh', overflowY: 'auto', background: 'var(--stone-100)' }}>
              {(() => {
                const sub = Math.round(Number(invoiceOrder.quantity || 0) * Number(invoiceOrder.unit_price || 0) * 100) / 100;
                const taxPct = Number(invoiceOrder.tax_percent || 0);
                const taxAmt = Number(invoiceOrder.tax_amount || (sub * taxPct / 100));
                const tot = Number(invoiceOrder.total_amount || (sub + taxAmt));
                const deliv = Number(invoiceOrder.dispatched_qty ?? (invoiceOrder.status === 'Dispatched' ? invoiceOrder.quantity : 0));
                return (
                  <OfficialInvoiceSheet
                    sheetId="sales-invoice-sheet"
                    mode="sales"
                    docNumber={invoiceOrder.order_number}
                    docDate={String(invoiceOrder.created_at || '').slice(0, 10) || new Date().toISOString().slice(0, 10)}
                    dueDate={invoiceOrder.due_date}
                    status={invoiceOrder.status}
                    party={{
                      name: invoiceOrder.customer_name,
                      brandName: invoiceOrder.brand_name,
                      code: invoiceOrder.customer_code,
                      contact: invoiceOrder.customer_contact,
                      phone: invoiceOrder.customer_phone,
                      email: invoiceOrder.customer_email,
                      address: invoiceOrder.customer_address,
                      taxNumber: invoiceOrder.customer_tax_number,
                      paymentTerms: invoiceOrder.customer_payment_terms || 'Net 30 Days',
                    }}
                    items={[{
                      name: invoiceOrder.product_name,
                      code: invoiceOrder.lot_number ? `Lots: ${invoiceOrder.lot_number}` : '',
                      orderedQty: invoiceOrder.quantity,
                      fulfilledQty: deliv,
                      unit: invoiceOrder.unit || 'pcs',
                      unitPrice: invoiceOrder.unit_price || 0,
                      totalPrice: sub > 0 ? sub : tot,
                    }]}
                    dispatches={invoiceOrder.dispatches || []}
                    subtotal={sub > 0 ? sub : tot}
                    taxPercent={taxPct}
                    taxAmount={taxAmt}
                    totalAmount={tot}
                    paidAmount={invoiceOrder.paid_amount || 0}
                    currency="€"
                    notes={invoiceOrder.notes}
                  />
                );
              })()}
            </div>
          </div>
        </div>
      )}

      {/* Smart Partial / Full Dispatch Modal */}
      {dispatchOrder && (
        <div className="modal-backdrop" onClick={() => setDispatchOrder(null)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 460 }}>
            <div className="modal-head">
              <h3>{L('صرف وتسليم للعميل (جزئي أو كلي)', 'Dispatch to Client (Partial / Full)')}</h3>
              <button type="button" onClick={() => setDispatchOrder(null)}>✕</button>
            </div>
            <form onSubmit={handleDispatchSubmit} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <div style={{ padding: '10px 12px', background: 'var(--stone-50)', borderRadius: 8, border: '1px solid var(--border)', fontSize: 12 }}>
                <div><strong>{dispatchOrder.order_number}</strong> · {dispatchOrder.customer_name}</div>
                <div style={{ marginTop: 4 }}>{L('المنتج:', 'Product:')} <strong>{dispatchOrder.product_name}</strong></div>
                <div style={{ marginTop: 4 }}>
                  {L('المطلوب:', 'Ordered:')} <strong>{dispatchOrder.quantity}</strong> · {L('تم تسليمه:', 'Delivered:')} <strong>{dispatchOrder.dispatched_qty || 0}</strong> · {L('المتبقي:', 'Remaining:')} <strong style={{ color: 'var(--amber-dark)' }}>{dispatchOrder.remaining_qty} {dispatchOrder.unit}</strong>
                </div>
              </div>
              <label>{L(`الكمية المراد تسليمها الآن (${dispatchOrder.unit})`, `Quantity to Dispatch Now (${dispatchOrder.unit})`)}
                <input
                  type="number"
                  step="0.01"
                  min="0.01"
                  max={dispatchOrder.remaining_qty}
                  required
                  value={dispatchQty}
                  onChange={e => setDispatchQty(e.target.value)}
                />
              </label>
              <button type="submit" className="btn-primary">{L('تأكيد الصرف وإصدار إذن التسليم ✓', 'Confirm FEFO Dispatch ✓')}</button>
            </form>
          </div>
        </div>
      )}

      {/* New Client / Brand Modal */}
      {showNewClient && (
        <div className="modal-backdrop" onClick={() => setShowNewClient(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 520 }}>
            <div className="modal-head">
              <h3>{L('تسجيل عميل / براند جديد', 'Register New Brand / Client')}</h3>
              <button type="button" onClick={() => setShowNewClient(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateClient} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <div className="form-row-2">
                <label>{L('اسم العميل / الشركة', 'Company / Client Name')}
                  <input required value={clientForm.name} onChange={e => setClientForm({ ...clientForm, name: e.target.value })}/>
                </label>
                <label>{L('اسم البراند التجاري', 'Commercial Brand Name')}
                  <input value={clientForm.brand_name} onChange={e => setClientForm({ ...clientForm, brand_name: e.target.value })}/>
                </label>
              </div>
              <div className="form-row-2">
                <label>{L('التصنيف', 'Client Type')}
                  <select value={clientForm.customer_type} onChange={e => setClientForm({ ...clientForm, customer_type: e.target.value })}>
                    <option value="Private Label Brand">{L('تصنيع للغير (Private Label)', 'Private Label Brand')}</option>
                    <option value="Retail Chain">{L('سلسلة محلات (Retail)', 'Retail Chain')}</option>
                    <option value="Distributor">{L('موزع / وكيل', 'Distributor')}</option>
                    <option value="Export">{L('تصدير خارجي', 'Export')}</option>
                  </select>
                </label>
                <label>{L('شروط الدفع', 'Payment Terms')}
                  <input value={clientForm.payment_terms} onChange={e => setClientForm({ ...clientForm, payment_terms: e.target.value })}/>
                </label>
              </div>
              <div className="form-row-2">
                <label>{L('مسؤول التواصل', 'Contact Person')}<input value={clientForm.contact_person} onChange={e => setClientForm({ ...clientForm, contact_person: e.target.value })}/></label>
                <label>{L('الهاتف', 'Phone')}<input value={clientForm.phone} onChange={e => setClientForm({ ...clientForm, phone: e.target.value })}/></label>
              </div>
              <div className="form-row-2">
                <label>{L('الرقم الضريبي', 'Tax / VAT Number')}<input value={clientForm.tax_number} onChange={e => setClientForm({ ...clientForm, tax_number: e.target.value })}/></label>
                <label>{L('العنوان', 'Address')}<input value={clientForm.address} onChange={e => setClientForm({ ...clientForm, address: e.target.value })}/></label>
              </div>
              <button type="submit" className="btn-primary">{L('حفظ العميل والبراند ✓', 'Save Client & Brand ✓')}</button>
            </form>
          </div>
        </div>
      )}

      {/* New Sales Order Modal */}
      {showNewOrder && (
        <div className="modal-backdrop" onClick={() => setShowNewOrder(false)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 560, width: '94vw', overflow: 'hidden' }}>
            <div className="modal-head">
              <h3>{L('تسجيل طلبية تصنيع / بيع جديدة', 'New Client Order & Invoice')}</h3>
              <button type="button" onClick={() => setShowNewOrder(false)}>✕</button>
            </div>
            <form onSubmit={handleCreateOrder} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12, maxHeight: '78vh', overflowY: 'auto' }}>
              <label>{L('اختر العميل / البراند', 'Select Client / Brand')}
                <select value={orderForm.customer_id} onChange={e => setOrderForm({ ...orderForm, customer_id: e.target.value })}>
                  <option value="">{L('-- عميل جديد غير مسجل --', '-- One-time / Walk-in Client --')}</option>
                  {customers.filter(c => c.status !== 'Suspended').map(c => (
                    <option key={c.id} value={c.id}>{c.name} {c.brand_name ? `(${c.brand_name})` : ''}</option>
                  ))}
                </select>
              </label>

              {!orderForm.customer_id && (
                <div className="form-row-2">
                  <label>{L('اسم العميل', 'Customer Name')}
                    <input required value={orderForm.customer_name} onChange={e => setOrderForm({ ...orderForm, customer_name: e.target.value })}/>
                  </label>
                  <label>{L('اسم البراند', 'Brand Name')}
                    <input value={orderForm.brand_name} onChange={e => setOrderForm({ ...orderForm, brand_name: e.target.value })}/>
                  </label>
                </div>
              )}

              <label>{L('المنتج', 'Product')}
                <select required value={orderForm.product_name} onChange={e => setOrderForm({ ...orderForm, product_name: e.target.value })}>
                  {(salesData.products || []).map(p => {
                    const st = finishedStock.find(x => x.product_name === p.product_name);
                    const avail = st ? `${Number(st.available_qty).toLocaleString()} ${st.unit || 'pcs'}` : L('0 (تحت التصنيع)', '0');
                    return <option key={p.code} value={p.product_name}>{p.product_name} — ({L('المتاح:', 'Avail:')} {avail})</option>;
                  })}
                </select>
              </label>

              <div className="form-row-3">
                <label>{L('الكمية المطلوبة', 'Quantity')}
                  <input type="number" step="0.1" min="0.1" required value={orderForm.quantity} onChange={e => {
                    const q = e.target.value;
                    setOrderForm(f => ({ ...f, quantity: q, paid_amount: recalcPayment(q, f.unit_price, f.tax_percent, f.payment_mode, f.deposit_percent) }));
                  }}/>
                </label>
                <label>{L('سعر الوحدة (€)', 'Unit Price (€)')}
                  <input type="number" step="0.01" min="0" required value={orderForm.unit_price} onChange={e => {
                    const p = e.target.value;
                    setOrderForm(f => ({ ...f, unit_price: p, paid_amount: recalcPayment(f.quantity, p, f.tax_percent, f.payment_mode, f.deposit_percent) }));
                  }}/>
                </label>
                <label>{L('الضريبة %', 'Tax %')}
                  <input type="number" step="0.5" min="0" max="100" value={orderForm.tax_percent} onChange={e => {
                    const tx = e.target.value;
                    setOrderForm(f => ({ ...f, tax_percent: tx, paid_amount: recalcPayment(f.quantity, f.unit_price, tx, f.payment_mode, f.deposit_percent) }));
                  }}/>
                </label>
              </div>

              <div className="form-row-2">
                <label>{L('طريقة الدفع', 'Payment Terms')}
                  <select value={orderForm.payment_mode} onChange={e => {
                    const m = e.target.value;
                    setOrderForm(f => ({ ...f, payment_mode: m, paid_amount: recalcPayment(f.quantity, f.unit_price, f.tax_percent, m, f.deposit_percent) }));
                  }}>
                    <option value="deposit">{L('عربون + الباقي عند التسليم', 'Deposit + Balance')}</option>
                    <option value="full">{L('دفع كامل (100%)', 'Full Upfront (100%)')}</option>
                    <option value="deferred">{L('آجل بالكامل (0%)', 'Deferred (0%)')}</option>
                  </select>
                </label>
                <label>{L('تاريخ الاستحقاق', 'Due Date')}
                  <input type="date" value={orderForm.due_date} onChange={e => setOrderForm({ ...orderForm, due_date: e.target.value })}/>
                </label>
              </div>

              {orderForm.payment_mode === 'deposit' && (
                <div className="form-row-2">
                  <label>{L('نسبة العربون (%)', 'Deposit %')}
                    <input type="number" min="0" max="100" value={orderForm.deposit_percent} onChange={e => {
                      const pct = e.target.value;
                      setOrderForm(f => ({ ...f, deposit_percent: pct, paid_amount: recalcPayment(f.quantity, f.unit_price, f.tax_percent, 'deposit', pct) }));
                    }}/>
                  </label>
                  <label>{L('المبلغ المدفوع (€)', 'Paid Deposit (€)')}
                    <input type="number" step="0.01" min="0" value={orderForm.paid_amount} onChange={e => setOrderForm({ ...orderForm, paid_amount: e.target.value })}/>
                  </label>
                </div>
              )}

              <div style={{ padding: '10px 12px', background: 'var(--stone-50)', borderRadius: 8, border: '1px solid var(--border)', fontSize: 12, display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8 }}>
                <span>{L('الإجمالي بالضريبة:', 'Total (incl. tax):')} <strong>€{modalTotal.toLocaleString()}</strong></span>
                <span style={{ color: 'var(--emerald-dark)' }}>{L('المدفوع:', 'Paid:')} <strong>€{modalPaid.toLocaleString()}</strong></span>
                <span style={{ color: modalRemaining > 0 ? 'var(--rose-dark)' : 'var(--stone-500)' }}>{L('المتبقي:', 'Remaining:')} <strong>€{modalRemaining.toLocaleString()}</strong></span>
              </div>

              <button type="submit" className="btn-primary">{L('حفظ الطلبية وإصدار الفاتورة ✓', 'Create Order & Invoice ✓')}</button>
            </form>
          </div>
        </div>
      )}

      {/* Collect Payment Modal */}
      {collectOrder && (
        <div className="modal-backdrop" onClick={() => setCollectOrder(null)}>
          <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 420 }}>
            <div className="modal-head">
              <h3>{L('تحصيل دفعة', 'Collect Payment')} — {collectOrder.order_number}</h3>
              <button type="button" onClick={() => setCollectOrder(null)}>✕</button>
            </div>
            <form onSubmit={handleCollectPayment} className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              <div style={{ fontSize: 12, color: 'var(--stone-500)' }}>
                {L('العميل:', 'Client:')} <strong>{collectOrder.customer_name}</strong>
              </div>
              <label>{L('المبلغ المحصّل (€)', 'Amount Collected (€)')}
                <input type="number" step="0.01" min="0.01" required value={collectAmt} onChange={e => setCollectAmt(e.target.value)}/>
              </label>
              <button type="submit" className="btn-primary">{L('تأكيد التحصيل ✓', 'Confirm Collection ✓')}</button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
