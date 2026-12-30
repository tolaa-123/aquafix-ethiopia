import { useMemo, useState } from 'react'
import {
  Activity, AlertCircle, ArrowRight, Bell, CheckCircle2, ChevronDown,
  ClipboardList, Droplets, Gauge, LayoutDashboard, MapPin, Menu, Package,
  Plus, Search, Settings2, ShieldCheck, Truck, Users, Wrench, X,
  ArrowUpRight, Clock3
} from 'lucide-react'

type Report = {
  id: string; scheme: string; location: string; issue: string
  priority: 'Critical' | 'High' | 'Medium'
  status: 'Needs review' | 'Assigned' | 'In progress'
  age: string
}

const seedReports: Report[] = [
  { id: 'AF-0248', scheme: 'Babile No. 02 Borehole', location: 'Babile Woreda · East Hararghe', issue: 'Pump not starting', priority: 'Critical', status: 'Needs review', age: '24 min ago' },
  { id: 'AF-0247', scheme: 'Tulu Kebele Water Point', location: 'Gursum Woreda · East Hararghe', issue: 'Low water output', priority: 'High', status: 'Assigned', age: '2 hours ago' },
  { id: 'AF-0246', scheme: 'Kersa Rural Scheme', location: 'Kersa Woreda · East Hararghe', issue: 'Pipe leakage', priority: 'Medium', status: 'In progress', age: '5 hours ago' },
]

const nav = [
  { label: 'Overview', icon: LayoutDashboard, group: 'WORKSPACE' },
  { label: 'Breakdown reports', icon: ClipboardList, count: '12', group: 'WORKSPACE' },
  { label: 'Work orders', icon: Wrench, group: 'WORKSPACE' },
  { label: 'Spare parts', icon: Package, group: 'WORKSPACE' },
  { label: 'Technicians', icon: Users, group: 'WORKSPACE' },
  { label: 'Suppliers', icon: Truck, group: 'WORKSPACE' },
  { label: 'Reports & analytics', icon: Gauge, group: 'MANAGEMENT' },
  { label: 'Settings', icon: Settings2, group: 'MANAGEMENT' },
]

function App() {
  const [active, setActive] = useState('Overview')
  const [reports, setReports] = useState(seedReports)
  const [query, setQuery] = useState('')
  const [showForm, setShowForm] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)
  const [location, setLocation] = useState('')
  const [issue, setIssue] = useState('')

  const filtered = useMemo(() => reports.filter(r =>
    [r.id, r.scheme, r.location, r.issue].join(' ').toLowerCase().includes(query.toLowerCase())
  ), [reports, query])

  function saveReport(e: React.FormEvent) {
    e.preventDefault()
    if (!location.trim() || !issue.trim()) return
    setReports(current => [{
      id: `AF-0${249 + current.length - seedReports.length}`,
      scheme: 'New community report', location, issue,
      priority: 'Medium', status: 'Needs review', age: 'Just now'
    }, ...current])
    setLocation(''); setIssue(''); setShowForm(false)
  }

  return <div className="app-shell">
    {mobileOpen && <button className="mobile-scrim" aria-label="Close navigation" onClick={() => setMobileOpen(false)} />}
    <aside className={`sidebar ${mobileOpen ? 'sidebar-open' : ''}`}>
      <div className="brand"><div className="brand-mark"><Droplets size={23}/></div><div><strong>AquaFix</strong><span>ETHIOPIA</span></div><button className="mobile-close" onClick={() => setMobileOpen(false)} aria-label="Close menu"><X size={19}/></button></div>
      <button className="workspace-switch"><span className="workspace-pin"><MapPin size={17}/></span><span><small>WORKSPACE</small><strong>East Hararghe Pilot</strong></span><ChevronDown size={16}/></button>
      <nav className="side-nav">
        {nav.map((item, i) => <div key={item.label}>
          {(i === 0 || item.group !== nav[i - 1].group) && <div className="nav-group">{item.group}</div>}
          <button className={`nav-link ${active === item.label ? 'active' : ''}`} onClick={() => { setActive(item.label); setMobileOpen(false) }}>
            <item.icon size={18}/><span>{item.label}</span>{item.count && <em>{item.count}</em>}
          </button>
        </div>)}
      </nav>
      <div className="sidebar-note"><ShieldCheck size={17}/><div><strong>Built for resilient water</strong><p>Connecting communities, technicians and spare-parts supply.</p></div></div>
      <div className="profile"><div className="avatar">AD</div><div><strong>Admin workspace</strong><small>Pilot administrator</small></div><ChevronDown size={16}/></div>
    </aside>

    <main className="main-content">
      <header className="topbar">
        <div className="heading-wrap"><button className="menu-button" onClick={() => setMobileOpen(true)} aria-label="Open navigation"><Menu size={20}/></button><div><div className="breadcrumb">Workspace <span>/</span> <b>{active}</b></div><h1>{active === 'Overview' ? 'Water operations overview' : active}</h1><p>Keep community water systems running with clear, coordinated maintenance.</p></div></div>
        <div className="top-actions"><button className="icon-button" aria-label="Search" onClick={() => document.getElementById('report-search')?.focus()}><Search size={18}/></button><button className="icon-button notification" aria-label="Notifications"><Bell size={18}/><i/></button><div className="avatar">AD</div></div>
      </header>

      {active === 'Overview' ? <>
        <section className="hero">
          <div className="hero-copy"><div className="eyebrow"><Activity size={14}/> OPERATIONS AT A GLANCE</div><h2>Reliable water starts with<br className="desktop-break"/> a faster response.</h2><p>One workspace to track reports, coordinate repairs and support local teams.</p></div>
          <div className="hero-actions"><button className="button-light" onClick={() => setShowForm(true)}><Plus size={17}/> Create report</button><button className="button-outline" onClick={() => setActive('Work orders')}>View work orders <ArrowRight size={15}/></button></div>
          <div className="hero-decoration"><Droplets size={118}/></div>
        </section>

        <div className="section-heading"><div><h2>Service overview</h2><p>Illustrative prototype figures · not live operational data</p></div><span className="demo-tag"><span/> DEMO DATA</span></div>
        <section className="stats-grid">
          {[
            { label: 'Water points tracked', value: '248', detail: 'Sample registry', icon: Droplets, tone: 'green' },
            { label: 'Open breakdowns', value: String(reports.length + 9), detail: '4 marked for urgent review', icon: AlertCircle, tone: 'orange' },
            { label: 'Repairs in progress', value: '18', detail: 'Sample work-order count', icon: Wrench, tone: 'blue' },
            { label: 'Technicians listed', value: '09', detail: 'Across 4 sample woredas', icon: Users, tone: 'gold' },
          ].map(card => <article className="stat-card" key={card.label}><div className="stat-top"><span>{card.label}</span><div className={`stat-icon ${card.tone}`}><card.icon size={19}/></div></div><strong>{card.value}</strong><small>{card.detail}</small></article>)}
        </section>

        <section className="dashboard-grid">
          <article className="panel reports-panel">
            <div className="panel-heading"><div><h2>Recent breakdown reports</h2><p>Latest community service requests</p></div><button className="text-link" onClick={() => setActive('Breakdown reports')}>All reports <ArrowRight size={15}/></button></div>
            <label className="search-field"><Search size={17}/><input id="report-search" value={query} onChange={e => setQuery(e.target.value)} placeholder="Search by report, location or issue..."/></label>
            <div className="table-wrap"><table><thead><tr><th>REPORT & LOCATION</th><th>ISSUE</th><th>PRIORITY</th><th>STATUS</th><th>REPORTED</th></tr></thead><tbody>
              {filtered.map(r => <tr key={r.id}><td><strong className="report-id">{r.id}</strong><b className="scheme-name">{r.scheme}</b><small className="location-name">{r.location}</small></td><td>{r.issue}</td><td><span className={`priority ${r.priority.toLowerCase()}`}>{r.priority}</span></td><td><span className="status"><i className={r.status === 'Needs review' ? 'red' : r.status === 'Assigned' ? 'amber' : 'green'}/>{r.status}</span></td><td className="age"><Clock3 size={13}/>{r.age}</td></tr>)}
            </tbody></table>{filtered.length === 0 && <div className="empty-state">No reports match your search.</div>}</div>
            <div className="panel-footer"><span>Showing {filtered.length} sample reports</span><button onClick={() => setActive('Breakdown reports')}>Open report register <ArrowRight size={14}/></button></div>
          </article>

          <div className="right-column">
            <article className="panel performance-panel"><div className="panel-heading"><div><h2>Service performance</h2><p>Monthly repair completion</p></div><span className="period-pill">This month</span></div><div className="performance-number">86<span>%</span><small><ArrowUpRight size={14}/> 4.5% <em>sample trend</em></small></div><div className="progress-track"><span/></div><div className="progress-labels"><span>0%</span><b>Illustrative metric</b><span>100%</span></div><div className="demo-explainer"><AlertCircle size={15}/> Connect verified repair records before using this metric.</div></article>
            <article className="panel reminders-panel"><div className="panel-heading"><div><h2>Upcoming maintenance</h2><p>Example preventive tasks</p></div><div className="reminder-icon"><CheckCircle2 size={18}/></div></div><div className="reminder-item"><div className="reminder-dot"/> <div><strong>Quarterly pump inspection</strong><small>Babile No. 02 · Due in 3 days</small></div></div><div className="reminder-item"><div className="reminder-dot"/> <div><strong>Water quality follow-up</strong><small>Tulu Kebele · Due in 1 week</small></div></div><button className="text-link" onClick={() => setActive('Work orders')}>View maintenance plan <ArrowRight size={15}/></button></article>
            <article className="trust-card"><div className="trust-icon"><ShieldCheck size={18}/></div><div><strong>Prototype environment</strong><p>Reports are temporary and stored only in this browser session. Sign-in, API and database are not connected yet.</p></div></article>
          </div>
        </section>
      </> : <section className="module-placeholder"><div className="module-icon"><activeIcon name={active}/></div><span className="eyebrow">AQUIFIX WORKSPACE</span><h2>{active}</h2><p>This module is part of the product roadmap. We will build it after the dashboard foundation is approved.</p><button className="button-primary" onClick={() => setActive('Overview')}>Return to overview <ArrowRight size={16}/></button></section>}
    </main>

    {showForm && <div className="modal-backdrop" onClick={() => setShowForm(false)}><form className="report-modal" onSubmit={saveReport} onClick={e => e.stopPropagation()}><div className="modal-heading"><div><span className="eyebrow">NEW SERVICE REQUEST</span><h2>Create breakdown report</h2><p>Add a sample report to the prototype.</p></div><button type="button" className="icon-button" onClick={() => setShowForm(false)} aria-label="Close"><X size={18}/></button></div><label>Location / Woreda<input required value={location} onChange={e => setLocation(e.target.value)} placeholder="e.g. Gursum Woreda, East Hararghe"/></label><label>Problem reported<input required value={issue} onChange={e => setIssue(e.target.value)} placeholder="e.g. Broken handpump handle"/></label><div className="modal-actions"><button type="button" className="button-muted" onClick={() => setShowForm(false)}>Cancel</button><button className="button-primary" type="submit">Save sample report <ArrowRight size={15}/></button></div></form></div>}
  </div>
}

function activeIcon({ name }: { name: string }) {
  const item = nav.find(n => n.label === name)
  const Icon = item?.icon ?? ClipboardList
  return <Icon size={25}/>
}

export default App
