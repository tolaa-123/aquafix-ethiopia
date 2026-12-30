import { useState } from 'react'
import {
  Activity, AlertCircle, ArrowDownRight, ArrowRight, ArrowUpRight,
  Bell, CheckCircle2, ChevronDown, CircleHelp, ClipboardList, Droplets,
  Gauge, LayoutDashboard, MapPin, Menu, Package, Plus, Search,
  Settings2, ShieldCheck, Truck, Users, Wrench, X
} from 'lucide-react'

type Report = {
  id: string
  location: string
  scheme: string
  issue: string
  priority: 'Critical' | 'High' | 'Medium'
  status: 'Needs review' | 'Assigned' | 'In progress'
  age: string
}

const initialReports: Report[] = [
  { id: 'AF-0248', location: 'Babile Woreda, East Hararghe', scheme: 'Babile No. 02 Borehole', issue: 'Pump not starting', priority: 'Critical', status: 'Needs review', age: '24 min ago' },
  { id: 'AF-0247', location: 'Gursum Woreda, East Hararghe', scheme: 'Tulu Kebele Water Point', issue: 'Low water output', priority: 'High', status: 'Assigned', age: '2 hours ago' },
  { id: 'AF-0246', location: 'Kersa Woreda, East Hararghe', scheme: 'Kersa Rural Scheme', issue: 'Pipe leakage', priority: 'Medium', status: 'In progress', age: '5 hours ago' },
]

const navItems = [
  { label: 'Overview', icon: LayoutDashboard },
  { label: 'Breakdown reports', icon: ClipboardList, count: '12' },
  { label: 'Work orders', icon: Wrench },
  { label: 'Spare parts', icon: Package },
  { label: 'Technicians', icon: Users },
  { label: 'Suppliers', icon: Truck },
]

function App() {
  const [active, setActive] = useState('Overview')
  const [reports, setReports] = useState(initialReports)
  const [showReport, setShowReport] = useState(false)
  const [mobileMenu, setMobileMenu] = useState(false)
  const [query, setQuery] = useState('')
  const [newIssue, setNewIssue] = useState('')
  const [newLocation, setNewLocation] = useState('')

  const visibleReports = reports.filter((r) =>
    [r.id, r.location, r.scheme, r.issue].join(' ').toLowerCase().includes(query.toLowerCase()),
  )

  function addReport(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault()
    if (!newIssue.trim() || !newLocation.trim()) return
    setReports((current) => [{
      id: `AF-0${249 + current.length - initialReports.length}`,
      location: newLocation,
      scheme: 'New community report',
      issue: newIssue,
      priority: 'Medium',
      status: 'Needs review',
      age: 'Just now',
    }, ...current])
    setNewIssue('')
    setNewLocation('')
    setShowReport(false)
  }

  return (
    <div className="app-shell" style={{ display: 'flex', minHeight: '100vh' }}>
      <aside className="sidebar" style={{ width: 258, flexShrink: 0, background: '#113f30', color: 'white', height: '100vh', position: 'sticky', top: 0, display: 'flex', flexDirection: 'column' }}>
        <div style={{ padding: '25px 22px 20px', display: 'flex', alignItems: 'center', gap: 11 }}>
          <div style={{ width: 40, height: 40, borderRadius: 13, background: '#d9eee4', color: '#14513d', display: 'grid', placeItems: 'center' }}><Droplets size={23} /></div>
          <div><div style={{ fontFamily: 'Manrope', fontWeight: 800, fontSize: 18, letterSpacing: '-.5px' }}>AquaFix</div><div style={{ fontSize: 10, letterSpacing: 2, opacity: .65, fontWeight: 700 }}>ETHIOPIA</div></div>
        </div>
        <div style={{ padding: '12px 14px 8px' }}><div style={{ background: 'rgba(255,255,255,.09)', border: '1px solid rgba(255,255,255,.1)', borderRadius: 12, padding: '11px 12px', display: 'flex', gap: 9, alignItems: 'center' }}><MapPin size={16} color="#a9d9c3" /><div style={{ flex: 1 }}><div style={{ fontSize: 11, opacity: .65 }}>Workspace</div><div style={{ fontSize: 13, fontWeight: 600 }}>East Hararghe Pilot</div></div><ChevronDown size={15} /></div></div>
        <div className="sidebar-scroll" style={{ overflowY: 'auto', padding: '20px 14px', flex: 1 }}>
          <div style={{ fontSize: 10, letterSpacing: 1.6, fontWeight: 700, opacity: .45, padding: '0 10px 10px' }}>WORKSPACE</div>
          <nav className="sidebar-nav" style={{ display: 'grid', gap: 5 }}>
            {navItems.map(({ label, icon: Icon, count }) => <button key={label} onClick={() => setActive(label)} style={{ display: 'flex', alignItems: 'center', gap: 12, width: '100%', border: 0, cursor: 'pointer', borderRadius: 10, padding: '11px 12px', color: active === label ? '#143f30' : 'rgba(255,255,255,.76)', background: active === label ? '#e3efe9' : 'transparent', textAlign: 'left', fontSize: 13, fontWeight: active === label ? 700 : 500 }}><Icon size={17} /> <span style={{ flex: 1 }}>{label}</span>{count && <span style={{ fontSize: 10, background: 'rgba(255,255,255,.13)', padding: '3px 7px', borderRadius: 6 }}>{count}</span>}</button>)}
          </nav>
          <div style={{ fontSize: 10, letterSpacing: 1.6, fontWeight: 700, opacity: .45, padding: '28px 10px 10px' }}>MANAGEMENT</div>
          <button onClick={() => setActive('Reports & analytics')} style={{ display: 'flex', alignItems: 'center', gap: 12, width: '100%', border: 0, cursor: 'pointer', borderRadius: 10, padding: '11px 12px', color: active === 'Reports & analytics' ? '#143f30' : 'rgba(255,255,255,.76)', background: active === 'Reports & analytics' ? '#e3efe9' : 'transparent', textAlign: 'left', fontSize: 13 }}><Gauge size={17} /> Reports & analytics</button>
          <button onClick={() => setActive('Settings')} style={{ display: 'flex', alignItems: 'center', gap: 12, width: '100%', border: 0, cursor: 'pointer', borderRadius: 10, padding: '11px 12px', color: active === 'Settings' ? '#143f30' : 'rgba(255,255,255,.76)', background: active === 'Settings' ? '#e3efe9' : 'transparent', textAlign: 'left', fontSize: 13, marginTop: 5 }}><Settings2 size={17} /> Settings</button>
        </div>
        <div style={{ margin: 14, padding: 13, borderRadius: 12, background: 'rgba(255,255,255,.08)', border: '1px solid rgba(255,255,255,.1)' }}><div style={{ display: 'flex', gap: 8, alignItems: 'center', marginBottom: 7 }}><ShieldCheck size={16} color="#a9d9c3" /><span style={{ fontSize: 11, fontWeight: 700 }}>Built for resilient water</span></div><p style={{ margin: 0, fontSize: 10, lineHeight: 1.6, opacity: .65 }}>Coordinating communities, technicians and spare-parts supply.</p></div>
        <div style={{ borderTop: '1px solid rgba(255,255,255,.12)', padding: '14px 18px', display: 'flex', alignItems: 'center', gap: 10 }}><div style={{ width: 33, height: 33, borderRadius: 50, background: '#d9eee4', color: '#164a38', display: 'grid', placeItems: 'center', fontWeight: 800, fontSize: 12 }}>AD</div><div style={{ flex: 1 }}><div style={{ fontSize: 12, fontWeight: 700 }}>Admin workspace</div><div style={{ fontSize: 10, opacity: .6 }}>Pilot administrator</div></div><ChevronDown size={15} /></div>
      </aside>

      <main className="main-content" style={{ flex: 1, minWidth: 0, padding: '30px 38px 45px', maxWidth: 1600, margin: '0 auto' }}>
        <header style={{ display: 'flex', alignItems: 'center', gap: 14, marginBottom: 32 }}>
          <button aria-label="Toggle navigation" onClick={() => setMobileMenu(!mobileMenu)} style={{ display: 'none', border: 0, background: 'white', padding: 9, borderRadius: 9 }}><Menu size={18} /></button>
          <div style={{ flex: 1 }}><div style={{ color: '#82938b', fontSize: 12, marginBottom: 5 }}>Workspace / <span style={{ color: '#376451' }}>{active}</span></div><h1 style={{ margin: 0, fontSize: 26, letterSpacing: '-1px', color: '#173d30' }}>{active === 'Overview' ? 'Water operations overview' : active}</h1><p style={{ margin: '7px 0 0', color: '#7d8d85', fontSize: 13 }}>Monitor service requests and keep community water systems running.</p></div>
          <div style={{ display: 'flex', gap: 10, alignItems: 'center' }}><button aria-label="Search reports" style={{ border: '1px solid #e5ece8', background: 'white', borderRadius: 10, padding: 10, color: '#587266' }}><Search size={17} /></button><button aria-label="Notifications" style={{ position: 'relative', border: '1px solid #e5ece8', background: 'white', borderRadius: 10, padding: 10, color: '#587266' }}><Bell size={17} /><span style={{ position: 'absolute', width: 6, height: 6, background: '#e17b56', borderRadius: 9, top: 8, right: 8 }} /></button><div style={{ width: 36, height: 36, borderRadius: 50, background: '#dcebe3', display: 'grid', placeItems: 'center', color: '#1a5a42', fontWeight: 800, fontSize: 12 }}>AD</div></div>
        </header>

        <section style={{ background: 'linear-gradient(110deg, #164c39, #28785a)', color: 'white', borderRadius: 18, padding: '24px 27px', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 20, marginBottom: 23, boxShadow: '0 12px 28px rgba(23,75,54,.13)' }}>
          <div><div style={{ display: 'flex', alignItems: 'center', gap: 7, fontSize: 11, opacity: .75, fontWeight: 700, letterSpacing: 1.1, marginBottom: 9 }}><Activity size={14} /> OPERATIONS SNAPSHOT</div><h2 style={{ margin: 0, fontSize: 21, letterSpacing: '-.5px' }}>Every repair starts with a clear picture.</h2><p style={{ margin: '8px 0 0', fontSize: 12, opacity: .75 }}>A shared workspace for faster, more accountable water-point maintenance.</p></div>
          <div style={{ display: 'flex', gap: 10, flexWrap: 'wrap' }}><button onClick={() => setShowReport(true)} style={{ border: 0, borderRadius: 9, padding: '11px 15px', background: '#e5f3eb', color: '#174b37', fontSize: 12, fontWeight: 800, cursor: 'pointer', display: 'flex', gap: 7, alignItems: 'center' }}><Plus size={15} /> New report</button><button onClick={() => setActive('Work orders')} style={{ border: '1px solid rgba(255,255,255,.3)', borderRadius: 9, padding: '11px 14px', background: 'transparent', color: 'white', fontSize: 12, fontWeight: 700, cursor: 'pointer' }}>View work orders <ArrowRight size={14} style={{ verticalAlign: 'middle' }} /></button></div>
        </section>

        <section className="stats-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(4, minmax(0, 1fr))', gap: 15, marginBottom: 23 }}>
          {[
            { label: 'Active water points', value: '248', note: '+8.2% this quarter', up: true, icon: Droplets, bg: '#e5f3eb', color: '#267657' },
            { label: 'Open breakdowns', value: String(reports.length + 9), note: '4 need urgent review', up: false, icon: AlertCircle, bg: '#fff0e9', color: '#c66b45' },
            { label: 'Repairs in progress', value: '18', note: '6 completed this week', up: true, icon: Wrench, bg: '#edf0ff', color: '#6877c8' },
            { label: 'Technicians available', value: '09', note: 'Across 4 woredas', up: true, icon: Users, bg: '#fff6df', color: '#b58a31' },
          ].map(({ label, value, note, up, icon: Icon, bg, color }) => <div key={label} style={{ background: 'white', border: '1px solid #e8eeea', borderRadius: 14, padding: '18px 18px 16px', boxShadow: '0 5px 18px rgba(28,65,48,.035)' }}><div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}><span style={{ color: '#788b80', fontSize: 11, fontWeight: 600 }}>{label}</span><span style={{ width: 33, height: 33, display: 'grid', placeItems: 'center', borderRadius: 10, background: bg, color }}><Icon size={16} /></span></div><div style={{ fontSize: 27, fontWeight: 800, fontFamily: 'Manrope', color: '#173e30', marginTop: 13 }}>{value}</div><div style={{ fontSize: 10, color: '#829189', marginTop: 5, display: 'flex', alignItems: 'center', gap: 4 }}>{up ? <ArrowUpRight size={13} color="#268568" /> : <ArrowDownRight size={13} color="#c66b45" />}{note}</div></div>)}
        </section>

        <section className="content-grid" style={{ display: 'grid', gridTemplateColumns: 'minmax(0, 1.65fr) minmax(270px, .85fr)', gap: 18 }}>
          <div style={{ background: 'white', border: '1px solid #e8eeea', borderRadius: 15, padding: 20, boxShadow: '0 5px 18px rgba(28,65,48,.035)' }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12, marginBottom: 17 }}><div><h3 style={{ margin: 0, fontSize: 15 }}>Recent breakdown reports</h3><p style={{ margin: '5px 0 0', fontSize: 11, color: '#89978f' }}>Latest community service requests</p></div><button onClick={() => setActive('Breakdown reports')} style={{ border: 0, background: 'transparent', color: '#267657', fontSize: 11, fontWeight: 700, cursor: 'pointer' }}>View all <ArrowRight size={13} style={{ verticalAlign: 'middle' }} /></button></div>
            <div style={{ position: 'relative', marginBottom: 13 }}><Search size={15} style={{ position: 'absolute', left: 12, top: 11, color: '#93a198' }} /><input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Search reports, locations or IDs..." style={{ width: '100%', border: '1px solid #e7ede9', background: '#fbfcfb', borderRadius: 9, padding: '10px 12px 10px 36px', outlineColor: '#268568', fontSize: 11 }} /></div>
            <div style={{ overflowX: 'auto' }}><table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'left', minWidth: 560 }}><thead><tr style={{ color: '#91a097', fontSize: 10, borderBottom: '1px solid #edf1ee' }}>{['REPORT / LOCATION', 'ISSUE', 'PRIORITY', 'STATUS', ''].map((x) => <th key={x} style={{ padding: '10px 8px', fontWeight: 700 }}>{x}</th>)}</tr></thead><tbody>{visibleReports.map((r) => <tr key={r.id} style={{ borderBottom: '1px solid #f0f3f1' }}><td style={{ padding: '13px 8px' }}><div style={{ color: '#2b6e50', fontWeight: 800, fontSize: 10 }}>{r.id}</div><div style={{ color: '#344d41', fontWeight: 700, fontSize: 11, marginTop: 3 }}>{r.scheme}</div><div style={{ color: '#94a097', fontSize: 10, marginTop: 3 }}>{r.location}</div></td><td style={{ color: '#53675d', fontSize: 11, padding: '13px 8px' }}>{r.issue}</td><td style={{ padding: '13px 8px' }}><span style={{ fontSize: 9, fontWeight: 800, padding: '5px 7px', borderRadius: 6, background: r.priority === 'Critical' ? '#fff0eb' : r.priority === 'High' ? '#fff6e5' : '#edf4f0', color: r.priority === 'Critical' ? '#c65f3f' : r.priority === 'High' ? '#b17b25' : '#39745a' }}>{r.priority}</span></td><td style={{ color: '#687d70', fontSize: 10, padding: '13px 8px' }}>{r.status}</td><td style={{ color: '#a0aaa4', fontSize: 10, padding: '13px 8px', whiteSpace: 'nowrap' }}>{r.age}</td></tr>)}</tbody></table>{visibleReports.length === 0 && <p style={{ textAlign: 'center', color: '#89978f', fontSize: 12, padding: 20 }}>No matching reports found.</p>}</div>
          </div>
          <div style={{ display: 'grid', gap: 18, alignContent: 'start' }}>
            <div style={{ background: 'white', border: '1px solid #e8eeea', borderRadius: 15, padding: 20 }}><div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}><h3 style={{ margin: 0, fontSize: 14 }}>Service performance</h3><span style={{ fontSize: 10, color: '#89978f' }}>This month</span></div><div style={{ display: 'flex', alignItems: 'end', gap: 9, marginTop: 22 }}><strong style={{ fontSize: 30, fontFamily: 'Manrope', color: '#194c38' }}>86%</strong><span style={{ color: '#278263', fontSize: 10, marginBottom: 6, fontWeight: 700 }}>+4.5% <ArrowUpRight size={12} style={{ verticalAlign: 'middle' }} /></span></div><div style={{ height: 7, borderRadius: 9, background: '#edf2ef', marginTop: 12, overflow: 'hidden' }}><div style={{ width: '86%', height: '100%', background: 'linear-gradient(90deg,#277b5a,#78bd94)', borderRadius: 9 }} /></div><p style={{ fontSize: 10, color: '#89978f', margin: '10px 0 0' }}>Illustrative demo metric — connect verified repair data before operational use.</p></div>
            <div style={{ background: '#fff', border: '1px solid #e8eeea', borderRadius: 15, padding: 20 }}><div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 15 }}><CheckCircle2 size={17} color="#268568" /><h3 style={{ margin: 0, fontSize: 14 }}>Maintenance reminders</h3></div>{[{ title: 'Quarterly pump inspection', meta: 'Babile No. 02 · Due in 3 days' }, { title: 'Water quality follow-up', meta: 'Tulu Kebele · Due in 1 week' }].map((item) => <div key={item.title} style={{ padding: '11px 0', borderTop: '1px solid #f0f3f1' }}><div style={{ fontSize: 11, fontWeight: 700, color: '#3b5145' }}>{item.title}</div><div style={{ fontSize: 10, color: '#93a097', marginTop: 4 }}>{item.meta}</div></div>)}<button onClick={() => setActive('Work orders')} style={{ marginTop: 8, border: 0, background: 'transparent', color: '#267657', fontSize: 11, fontWeight: 700, padding: 0, cursor: 'pointer' }}>Open maintenance plan <ArrowRight size={13} style={{ verticalAlign: 'middle' }} /></button></div>
            <div style={{ background: '#eaf4ee', border: '1px solid #d9e9df', borderRadius: 15, padding: 18, display: 'flex', gap: 10 }}><CircleHelp size={18} color="#39795a" /><div><div style={{ fontSize: 11, color: '#285b42', fontWeight: 800 }}>Pilot prototype</div><p style={{ margin: '5px 0 0', fontSize: 10, lineHeight: 1.6, color: '#668173' }}>Dashboard uses sample data. Reports are held in browser memory only; authentication, API and database will be added in later milestones.</p></div></div>
          </div>
        </section>
      </main>

      {showReport && <div role="presentation" onClick={() => setShowReport(false)} style={{ position: 'fixed', inset: 0, background: 'rgba(12,35,26,.45)', display: 'grid', placeItems: 'center', padding: 18, zIndex: 10 }}><form onSubmit={addReport} onClick={(e) => e.stopPropagation()} style={{ width: 'min(100%, 440px)', background: 'white', borderRadius: 17, padding: 24, boxShadow: '0 25px 80px rgba(0,0,0,.2)' }}><div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 18 }}><div><h2 style={{ margin: 0, fontSize: 19 }}>Create breakdown report</h2><p style={{ margin: '5px 0 0', color: '#829189', fontSize: 11 }}>Add a sample report to this prototype.</p></div><button type="button" onClick={() => setShowReport(false)} style={{ border: 0, background: '#f1f5f2', borderRadius: 8, padding: 8, cursor: 'pointer' }}><X size={16} /></button></div><label style={{ display: 'block', fontSize: 11, fontWeight: 700, marginBottom: 7 }}>Location / Woreda</label><input required value={newLocation} onChange={(e) => setNewLocation(e.target.value)} placeholder="e.g. Gursum Woreda, East Hararghe" style={{ width: '100%', padding: 11, border: '1px solid #dfe8e2', borderRadius: 8, marginBottom: 15, fontSize: 12 }} /><label style={{ display: 'block', fontSize: 11, fontWeight: 700, marginBottom: 7 }}>Problem reported</label><input required value={newIssue} onChange={(e) => setNewIssue(e.target.value)} placeholder="e.g. Broken handpump handle" style={{ width: '100%', padding: 11, border: '1px solid #dfe8e2', borderRadius: 8, marginBottom: 18, fontSize: 12 }} /><button type="submit" style={{ width: '100%', padding: 12, border: 0, borderRadius: 9, background: '#186349', color: 'white', fontWeight: 800, cursor: 'pointer' }}>Save sample report</button></form></div>}
    </div>
  )
}

export default App