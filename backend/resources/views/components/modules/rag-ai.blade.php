@verbatim
// Cosmetics Factory RAG Technical Assistant (Ollama + ChromaDB + Reranker via Laravel Proxy)
function RagAssistant({ user, notify }) {
  const { L } = useLang();
  const [statusData, setStatusData] = useState(null);
  const [statusLoading, setStatusLoading] = useState(true);
  const [providers, setProviders] = useState([]);
  const [selectedProvider, setSelectedProvider] = useState('auto');
  const [machines, setMachines] = useState([]);
  const [selectedMachine, setSelectedMachine] = useState('');
  const [documents, setDocuments] = useState([]);
  const [docsLoading, setDocsLoading] = useState(false);

  const [messages, setMessages] = useState([]);
  const [input, setInput] = useState('');
  const [sending, setSending] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  const [uploadFile, setUploadFile] = useState(null);
  const [uploadMachine, setUploadMachine] = useState('');
  const [uploading, setUploading] = useState(false);
  const [uploadProgress, setUploadProgress] = useState('');

  const chatEndRef = useRef(null);
  const canManageDocs = ['Admin', 'QA Manager', 'R&D Chemist'].includes(user?.role);

  useEffect(() => {
    if (chatEndRef.current) {
      chatEndRef.current.scrollIntoView({ behavior: 'smooth' });
    }
  }, [messages, sending]);

  const checkStatus = async (forceRefresh = false) => {
    setStatusLoading(true);
    try {
      const url = forceRefresh ? '/api/v1/ai/assistant/status?refresh=1' : '/api/v1/ai/assistant/status';
      const { ok, data } = await apiJson(url);
      if (ok && data) {
        setStatusData(data);
        if (Array.isArray(data.providers)) setProviders(data.providers);
        if (Array.isArray(data.health?.available_machines) && data.health.available_machines.length > 0) {
          setMachines(data.health.available_machines);
        }
      }
    } finally {
      setStatusLoading(false);
    }
  };

  const loadMachinesAndDocs = async () => {
    setDocsLoading(true);
    try {
      const [mRes, dRes] = await Promise.all([
        apiJson('/api/v1/ai/assistant/machines'),
        apiJson('/api/v1/ai/assistant/documents'),
      ]);
      if (mRes.ok && Array.isArray(mRes.data?.machines)) setMachines(mRes.data.machines);
      if (dRes.ok && Array.isArray(dRes.data?.documents)) setDocuments(dRes.data.documents);
    } finally {
      setDocsLoading(false);
    }
  };

  useEffect(() => {
    checkStatus(false);
    loadMachinesAndDocs();
  }, []);

  const handleSend = async (e) => {
    if (e) e.preventDefault();
    const text = input.trim();
    if (!text || sending) return;

    setErrorMsg('');
    const historyToSend = messages
      .slice(-8)
      .filter(m => !m.is_error && m.content)
      .map(m => ({ role: m.role, content: String(m.content).slice(0, 1500) }));
    const nextUserMsg = { role: 'user', content: text };
    setMessages(prev => [...prev, nextUserMsg]);
    setInput('');
    setSending(true);

    try {
      const { ok, data, errorMsg: apiErr } = await apiJson('/api/v1/ai/assistant/chat', {
        method: 'POST',
        body: JSON.stringify({
          message: text,
          machine_name: selectedMachine || null,
          provider: selectedProvider || 'auto',
          chat_history: historyToSend,
        }),
      });

      if (!ok) {
        const msg = apiErr || L('تعذر الاتصال بالمساعد الذكي.', 'Failed to contact RAG Assistant.');
        setErrorMsg(msg);
        setMessages(prev => [
          ...prev,
          { role: 'assistant', content: `⚠ ${msg}`, is_error: true, citations: [] },
        ]);
        return;
      }

      setMessages(prev => [
        ...prev,
        {
          role: 'assistant',
          content: data.answer || '',
          citations: Array.isArray(data.citations) ? data.citations : [],
          is_fallback: Boolean(data.is_fallback),
          provider_used: data.provider_used || 'local_mysql',
          quota_exceeded: Boolean(data.quota_exceeded),
          notice: data.notice || null,
        },
      ]);
    } catch (err) {
      setErrorMsg(L('حدث خطأ غير متوقع أثناء إرسال السؤال.', 'Unexpected network error.'));
    } finally {
      setSending(false);
    }
  };

  const loadTesseract = () => new Promise((resolve, reject) => {
    if (window.Tesseract) return resolve(window.Tesseract);
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
    script.crossOrigin = 'anonymous';
    script.onload = () => (window.Tesseract ? resolve(window.Tesseract) : reject(new Error('Tesseract failed to initialize')));
    script.onerror = () => reject(new Error('Could not load OCR engine from CDN'));
    document.head.appendChild(script);
  });

  const extractPdfWithPdfJs = async (file, onProgress) => {
    if (!window.pdfjsLib) {
      throw new Error('pdf.js library is not loaded');
    }
    const arrayBuffer = await file.arrayBuffer();
    const loadingTask = window.pdfjsLib.getDocument({
      data: new Uint8Array(arrayBuffer),
      disableFontFace: true,
    });
    const pdf = await loadingTask.promise;
    const pageParts = [];
    const scannedPages = [];

    for (let i = 1; i <= pdf.numPages; i++) {
      if (onProgress) onProgress(L(`جاري قراءة صفحة ${i} من ${pdf.numPages}...`, `Reading page ${i} of ${pdf.numPages}...`));
      const page = await pdf.getPage(i);
      const textContent = await page.getTextContent();
      const pageText = (textContent.items || []).map(it => it.str || '').join(' ').replace(/\s+/g, ' ').trim();
      if (pageText && pageText.length >= 15) {
        pageParts.push({ page: i, text: pageText });
      } else {
        scannedPages.push(i);
      }
    }

    // Automatic browser OCR for scanned image-only pages (zero server load, zero quota)
    if (scannedPages.length > 0) {
      if (onProgress) onProgress(L('الملف مصوّر (Scan) — جاري تشغيل محرك OCR مجاني في المتصفح...', 'Image-only PDF detected — loading free browser OCR engine...'));
      const Tesseract = await loadTesseract();
      const worker = await Tesseract.createWorker('eng+ara');
      try {
        for (let idx = 0; idx < scannedPages.length; idx++) {
          const pageNum = scannedPages[idx];
          if (onProgress) onProgress(L(`جاري استخراج النص بـ OCR: صفحة ${pageNum} (${idx + 1}/${scannedPages.length})...`, `OCR scanning page ${pageNum} (${idx + 1}/${scannedPages.length})...`));
          const page = await pdf.getPage(pageNum);
          const viewport = page.getViewport({ scale: 1.8 });
          const canvas = document.createElement('canvas');
          canvas.width = viewport.width;
          canvas.height = viewport.height;
          const ctx = canvas.getContext('2d');
          await page.render({ canvasContext: ctx, viewport }).promise;
          const ocrResult = await worker.recognize(canvas);
          const ocrText = (ocrResult?.data?.text || '').replace(/\r\n|\r/g, '\n').trim();
          if (ocrText.length >= 5) {
            pageParts.push({ page: pageNum, text: ocrText });
          }
          canvas.width = 0;
          canvas.height = 0;
        }
      } finally {
        await worker.terminate();
      }
    }

    pageParts.sort((a, b) => a.page - b.page);
    return {
      numPages: pdf.numPages,
      ocrUsed: scannedPages.length > 0,
      text: pageParts.map(p => `[Page ${p.page}]\n${p.text}`).join('\n\n').trim(),
    };
  };

  const handleUpload = async (e) => {
    e.preventDefault();
    if (!uploadFile || uploading) return;
    setErrorMsg('');
    setUploadProgress('');
    setUploading(true);
    try {
      let fileToUpload = uploadFile;
      const lowerName = (uploadFile.name || '').toLowerCase();

      // Automatically extract text (with OCR fallback for scanned PDFs) in the browser
      if (lowerName.endsWith('.pdf')) {
        if (!window.pdfjsLib) {
          setErrorMsg(L('مكتبة قراءة PDF غير محمّلة — اعمل Ctrl+Shift+R أو ارفع الملف بصيغة TXT / DOCX.', 'pdf.js is not loaded — press Ctrl+Shift+R or upload as TXT / DOCX.'));
          return;
        }
        try {
          const pdfRes = await extractPdfWithPdfJs(uploadFile, (msg) => setUploadProgress(msg));
          if (!pdfRes.text || pdfRes.text.length < 10) {
            setErrorMsg(L(
              `تم فحص ${pdfRes.numPages} صفحة بالـ OCR لكن لم يتم العثور على نص واضح.`,
              `Scanned ${pdfRes.numPages} page(s) with OCR but no readable text was found.`
            ));
            return;
          }
          const baseName = uploadFile.name.replace(/\.pdf$/i, '') + '.txt';
          fileToUpload = new File([pdfRes.text], baseName, { type: 'text/plain' });
          setUploadProgress(L('جاري حفظ وفهرسة النص في قاعدة البيانات...', 'Saving & indexing extracted text...'));
        } catch (pdfErr) {
          setErrorMsg(L(
            `تعذر استخراج النص من PDF (${pdfErr?.message || 'error'}) — جرّب رفعه بصيغة .TXT أو .DOCX.`,
            `Could not read PDF in browser (${pdfErr?.message || 'error'}) — try uploading as .TXT or .DOCX.`
          ));
          return;
        }
      }

      const formData = new FormData();
      formData.append('file', fileToUpload);
      if (fileToUpload !== uploadFile) {
        formData.append('original_file', uploadFile);
      }
      if (uploadMachine.trim()) formData.append('machine_name', uploadMachine.trim());

      const token = window.getAuthToken ? window.getAuthToken() : '';
      const headers = { 'Accept': 'application/json' };
      if (token) headers['Authorization'] = `Bearer ${token}`;

      const res = await fetch('/api/v1/ai/assistant/documents/upload', {
        method: 'POST',
        headers,
        body: formData,
      });

      if (res.status === 401) {
        if (window.setAuthToken) window.setAuthToken('');
        window.dispatchEvent(new CustomEvent('bif:unauthorized'));
        return;
      }

      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
        setErrorMsg(firstErr || data?.message || L('فشل رفع الكتالوج.', 'Failed to upload manual.'));
        return;
      }

      setUploadFile(null);
      setUploadMachine('');
      notify(L('تم رفع الملف وفهرسته بنجاح', 'Manual uploaded & indexed'));
      loadMachinesAndDocs();
      checkStatus(true);
    } finally {
      setUploading(false);
      setUploadProgress('');
    }
  };

  const openDocument = async (docId, pageNum = null) => {
    if (!docId) return;
    setErrorMsg('');
    try {
      const token = window.getAuthToken ? window.getAuthToken() : '';
      const headers = {};
      if (token) headers['Authorization'] = `Bearer ${token}`;

      const res = await fetch(`/api/v1/ai/assistant/documents/${encodeURIComponent(docId)}/view`, { headers });
      if (res.status === 401) {
        if (window.setAuthToken) window.setAuthToken('');
        window.dispatchEvent(new CustomEvent('bif:unauthorized'));
        return;
      }
      if (!res.ok) {
        const errData = await res.json().catch(() => ({}));
        setErrorMsg(errData?.message || L('تعذر فتح الملف. احذف الملف وأعد رفعه مرة واحدة لتفعيل المعاينة.', 'Could not open file. Delete and re-upload it once to enable browser preview.'));
        return;
      }
      const blob = await res.blob();
      const blobUrl = URL.createObjectURL(blob);
      const isPdf = (blob.type || '').includes('pdf');
      const targetUrl = isPdf && pageNum ? `${blobUrl}#page=${pageNum}` : blobUrl;
      window.open(targetUrl, '_blank', 'noopener,noreferrer');
      setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
    } catch (err) {
      setErrorMsg(L('حدث خطأ أثناء فتح الملف.', 'Unexpected error opening document.'));
    }
  };

  const handleDeleteDoc = async (docId) => {
    if (!docId) return;
    const { ok, errorMsg: apiErr } = await apiJson(`/api/v1/ai/assistant/documents/${encodeURIComponent(docId)}`, {
      method: 'DELETE',
    });
    if (!ok) {
      setErrorMsg(apiErr || L('تعذر حذف الملف.', 'Failed to delete document.'));
      return;
    }
    notify(L('تم حذف الملف من قاعدة المعرفة', 'Document removed'));
    loadMachinesAndDocs();
    checkStatus(true);
  };

  const health = statusData?.health || {};
  const isOnline = Boolean(health.online);
  const trHealthMsg = (h) => {
    if (h?.mode === 'local_mysql' && h?.online) return L('يعمل مباشرة من قاعدة بيانات MySQL على Hostinger — مجاني 100% وبدون أي حد استخدام (24/7).', 'Built-in Hostinger MySQL Knowledge Base active — 100% Free, 24/7, Zero Quotas.');
    if (h?.status === 'migration_needed') return L('يجب تشغيل php artisan migrate --force لتفعيل جداول قاعدة المعرفة.', 'Run php artisan migrate --force to initialize knowledge base tables.');
    if (h?.online && h?.ollama_connected) return L('المساعد الذكي و Ollama متصلان وجاهزان.', 'RAG Assistant & Ollama LLM are online and ready.');
    if (h?.online) return L('الخدمة متصلة ولكن Ollama غير متصل حالياً.', 'RAG service is reachable, but Ollama LLM is offline.');
    if (h?.status === 'disabled') return L('الخدمة معطّلة مؤقتاً من ملف الإعدادات.', 'RAG Assistant is disabled via RAG_ENABLED=false.');
    if (h?.status === 'unconfigured') return L('رابط الخدمة (RAG_API_URL) غير مضاف بعد في backend/.env.', 'RAG_API_URL is not configured yet in backend/.env.');
    return L('تعذر الوصول لخدمة المساعد الذكي (تأكد من تشغيل السيرفر / Cloudflare Tunnel).', 'Could not reach the RAG Assistant service.');
  };

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المساعد الفني الذكي · RAG CHATBOT', 'TECHNICAL ASSISTANT · RAG CHATBOT')}</span>
          <h1>{L('شات بوت الماكينات والكتالوجات (AI)', 'Factory Machine & Manual Assistant')}</h1>
          <p>{L('اسأل بالعربي أو الإنجليزي عن أعطال الماكينات وإجراءات التشغيل والكتالوجات — يرد بالمصدر وأرقام الصفحات، ويعمل محلياً بدون أي حدود استخدام.', 'Ask in Arabic or English about machine troubleshooting, SOPs, and manuals — cites exact sources & page numbers with zero usage quotas.')}</p>
        </div>
        <div className="head-actions" style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <Button variant="secondary" icon="clock" onClick={() => { checkStatus(true); loadMachinesAndDocs(); }} disabled={statusLoading}>
            {statusLoading ? L('جاري الفحص...', 'Checking...') : L('فحص الاتصال', 'Check Health')}
          </Button>
          {messages.length > 0 && (
            <Button variant="secondary" icon="trash" onClick={() => setMessages([])}>
              {L('مسح المحادثة', 'Clear Chat')}
            </Button>
          )}
        </div>
      </div>

      {/* Health Card */}
      <div className="card card-pad" style={{ marginBottom: 18, padding: 16, display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
          <div style={{ width: 40, height: 40, borderRadius: 12, display: 'grid', placeItems: 'center', background: isOnline ? 'var(--emerald-light)' : 'var(--amber-light)', color: isOnline ? 'var(--emerald-dark)' : 'var(--amber-dark)' }}>
            <Icon name="sparkles" size={20}/>
          </div>
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
              <strong style={{ fontSize: 14 }}>{L('حالة المساعد الذكي (RAG + Ollama)', 'RAG Assistant Status')}</strong>
              <Status type={isOnline && health.ollama_connected ? 'approved' : (isOnline ? 'warning' : 'danger')}>
                {isOnline && health.ollama_connected ? L('متصل وجاهز', 'Online') : (health.status || 'Offline')}
              </Status>
            </div>
            <div style={{ fontSize: 12, color: 'var(--stone-500)', marginTop: 3 }}>
              {trHealthMsg(health)}
              {health.host && <span style={{ marginInlineStart: 8, fontFamily: 'monospace' }}>({health.host})</span>}
            </div>
          </div>
        </div>
        <div style={{ display: 'flex', gap: '8px 16px', fontSize: 12, flexWrap: 'wrap' }}>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('الموديل', 'Model')}: </span><strong>{health.ollama_model || '—'}</strong></div>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('الأجزاء المفهرسة', 'Chunks')}: </span><strong>{health.vector_db_chunks ?? 0}</strong></div>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('زمن الرد', 'Latency')}: </span><strong>{health.latency_ms ? `${health.latency_ms} ms` : '—'}</strong></div>
        </div>
      </div>

      {errorMsg && (
        <div className="card card-pad" style={{ marginBottom: 16, padding: 14, borderColor: 'var(--rose)', background: 'var(--rose-light)', color: 'var(--rose-dark)', fontSize: 13, fontWeight: 600 }}>
          ⚠ {errorMsg}
        </div>
      )}

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 320px), 1fr))', gap: 18, alignItems: 'start' }}>
        {/* Chat Column */}
        <div className="card card-pad" style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 12, minWidth: 0, gridColumn: 'span 1' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 10, flexWrap: 'wrap' }}>
            <h3 style={{ margin: 0, fontSize: 15 }}>{L('المحادثة الفنية المباشرة', 'Live Technical Chat')}</h3>
            <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', alignItems: 'center' }}>
              <select className="erp-input" style={{ maxWidth: 230 }} value={selectedProvider} onChange={e => setSelectedProvider(e.target.value)}>
                <option value="auto">{L('الموديل: تلقائي (Auto)', 'Model: Auto')}</option>
                {providers.map(p => (
                  <option key={p.id} value={p.id}>
                    {p.label}{!p.configured ? L(' (غير مفعّل)', ' (Not set)') : ''}
                  </option>
                ))}
              </select>
              <select className="erp-input" style={{ maxWidth: 220 }} value={selectedMachine} onChange={e => setSelectedMachine(e.target.value)}>
                <option value="">{L('كل الماكينات والكتالوجات', 'All Machines & Manuals')}</option>
                {machines.map(m => <option key={m} value={m}>{m}</option>)}
              </select>
            </div>
          </div>

          <div style={{ minHeight: 320, maxHeight: 460, overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: 10, padding: 12, background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 12 }}>
            {messages.length === 0 ? (
              <div style={{ textAlign: 'center', padding: '56px 16px', color: 'var(--stone-500)', fontSize: 13 }}>
                <div style={{ marginBottom: 8, opacity: 0.6 }}><Icon name="sparkles" size={28}/></div>
                <strong>{L('ابدأ بسؤال فني عن أي ماكينة أو عطل', 'Ask any technical question about your machines')}</strong>
                <div style={{ fontSize: 11, marginTop: 6 }}>
                  {L('مثال: "ما أسباب الخطأ E04 في ماكينة التعبئة وكيف يمكن حله؟"', 'Example: "What is the max capacity of Nordenmatic 702?"')}
                </div>
              </div>
            ) : messages.map((msg, idx) => {
              const isUser = msg.role === 'user';
              return (
                <div key={idx} style={{ alignSelf: isUser ? 'flex-start' : 'flex-end', maxWidth: '88%', background: isUser ? 'var(--noir-950)' : '#fff', color: isUser ? '#f5f1ea' : 'var(--noir-900)', border: isUser ? 'none' : '1px solid var(--stone-200)', borderRadius: 12, padding: '10px 14px', fontSize: 13, whiteSpace: 'pre-wrap', lineHeight: 1.6 }}>
                  {!isUser && msg.notice && (
                    <div style={{ marginBottom: 8, padding: '6px 10px', borderRadius: 8, background: msg.quota_exceeded ? 'var(--rose-light)' : 'var(--amber-light)', color: msg.quota_exceeded ? 'var(--rose-dark)' : 'var(--amber-dark)', fontSize: 11, fontWeight: 700 }}>
                      {msg.notice}
                    </div>
                  )}
                  <div>{msg.content}</div>
                  {!isUser && msg.provider_used && (
                    <div style={{ marginTop: 6, fontSize: 10, color: 'var(--stone-400)', fontWeight: 600 }}>
                      {L('المزوّد:', 'Provider:')} {msg.provider_used}
                    </div>
                  )}
                  {!isUser && Array.isArray(msg.citations) && msg.citations.length > 0 && (
                    <div style={{ marginTop: 8, paddingTop: 8, borderTop: '1px solid var(--stone-200)', fontSize: 11, color: 'var(--stone-500)', display: 'flex', flexDirection: 'column', gap: 5 }}>
                      <strong>{L('المصادر (اضغط لفتح الملف):', 'Sources (click to open):')}</strong>
                      {msg.citations.map((c, i) => {
                        const pageNum = Array.isArray(c.pages) && c.pages.length > 0 ? c.pages[0] : null;
                        const label = `${c.file}${c.pages?.length ? ` (${L('صفحة', 'p.')} ${c.pages.join(', ')})` : ''}`;
                        return c.doc_id ? (
                          <button
                            key={i}
                            type="button"
                            onClick={() => openDocument(c.doc_id, pageNum)}
                            style={{ textAlign: 'start', background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 8, padding: '4px 8px', fontSize: 11, color: 'var(--noir-900)', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', gap: 6, width: 'fit-content', maxWidth: '100%' }}
                          >
                            <Icon name="file" size={13}/>
                            <span style={{ textDecoration: 'underline', overflow: 'hidden', textOverflow: 'ellipsis' }}>{label}</span>
                          </button>
                        ) : (
                          <div key={i}>• {label}</div>
                        );
                      })}
                    </div>
                  )}
                </div>
              );
            })}
            {sending && (
              <div style={{ alignSelf: 'flex-end', background: '#fff', border: '1px solid var(--stone-200)', borderRadius: 12, padding: '10px 14px', fontSize: 12, color: 'var(--stone-500)' }}>
                {L('جاري البحث في الكتالوجات وصياغة الإجابة...', 'Searching manuals & generating answer...')}
              </div>
            )}
            <div ref={chatEndRef}/>
          </div>

          <form onSubmit={handleSend} style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <input
              className="erp-input"
              style={{ flex: 1, minWidth: 180 }}
              value={input}
              onChange={e => setInput(e.target.value)}
              placeholder={L('اكتب سؤالك هنا (عربي أو English)...', 'Type your question (Arabic or English)...')}
              disabled={sending}
            />
            <Button type="submit" variant="primary" icon="arrow" disabled={sending || !input.trim()}>
              {sending ? L('جاري الإرسال...', 'Sending...') : L('إرسال', 'Send')}
            </Button>
          </form>
        </div>

        {/* Manuals & Knowledge Base Column */}
        <div className="card card-pad" style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14, minWidth: 0 }}>
          <h3 style={{ margin: 0, fontSize: 15 }}>{L('الكتالوجات وقاعدة المعرفة', 'Manuals & Knowledge Base')}</h3>

          {canManageDocs && (
            <form onSubmit={handleUpload} style={{ display: 'flex', flexDirection: 'column', gap: 10, padding: 12, background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 10 }}>
              <input className="erp-input" value={uploadMachine} onChange={e => setUploadMachine(e.target.value)} placeholder={L('اسم الماكينة (اختياري)', 'Machine name (optional)')}/>
              <input className="erp-input" type="file" accept=".pdf,.docx,.doc,.txt,.csv,.xlsx,.xls" onChange={e => setUploadFile(e.target.files?.[0] || null)}/>
              <Button type="submit" variant="secondary" icon="plus" disabled={uploading || !uploadFile}>
                {uploading ? L('جاري الرفع والفهرسة...', 'Uploading...') : L('رفع كتالوج جديد', 'Upload Manual')}
              </Button>
              {uploadProgress && (
                <div style={{ fontSize: 11, color: 'var(--emerald-dark)', fontWeight: 600 }}>
                  ⏳ {uploadProgress}
                </div>
              )}
            </form>
          )}

          {docsLoading ? (
            <Loader text={L('جاري تحميل الكتالوجات...', 'Loading documents...')}/>
          ) : documents.length === 0 ? (
            <div style={{ fontSize: 12, color: 'var(--stone-500)', textAlign: 'center', padding: 20 }}>
              {L('لا توجد كتالوجات محمّلة حالياً (أو الخدمة غير متصلة).', 'No indexed documents yet (or RAG service offline).')}
            </div>
          ) : (
            <div className="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>{L('الملف', 'File')}</th>
                    <th>{L('الماكينة', 'Machine')}</th>
                    <th>{L('الأجزاء', 'Chunks')}</th>
                    {canManageDocs && <th>{L('حذف', 'Delete')}</th>}
                  </tr>
                </thead>
                <tbody>
                  {documents.map((doc, idx) => (
                    <tr key={doc.doc_id || doc.id || idx}>
                      <td>
                        <button
                          type="button"
                          onClick={() => openDocument(doc.doc_id || doc.id)}
                          style={{ background: 'none', border: 0, padding: 0, textAlign: 'start', cursor: 'pointer', color: 'var(--noir-950)', textDecoration: 'underline', fontWeight: 700, fontSize: 12 }}
                        >
                          {doc.filename || doc.name || doc.source_file || '—'}
                        </button>
                      </td>
                      <td style={{ fontSize: 12 }}>{doc.machine_name || '—'}</td>
                      <td>{doc.chunk_count ?? doc.chunks ?? '—'}</td>
                      {canManageDocs && (
                        <td>
                          <button type="button" className="btn-ghost" style={{ color: 'var(--rose-dark)', fontSize: 12 }} onClick={() => handleDeleteDoc(doc.doc_id || doc.id)}>
                            {L('حذف', 'Delete')}
                          </button>
                        </td>
                      )}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
@endverbatim
