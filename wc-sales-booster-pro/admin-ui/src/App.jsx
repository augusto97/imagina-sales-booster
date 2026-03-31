import React, { useState } from 'react';
import { HashRouter, Routes, Route, useNavigate } from 'react-router-dom';
import Sidebar from './components/Layout/Sidebar';
import TopBar from './components/Layout/TopBar';
import ContentArea from './components/Layout/ContentArea';
import Dashboard from './pages/Dashboard';
import ModulePage from './pages/ModulePage';
import SettingsPage from './pages/SettingsPage';
import AnalyticsPage from './pages/AnalyticsPage';
import HealthPage from './pages/HealthPage';
import SizeGuidesPage from './pages/SizeGuidesPage';
import RulesPage from './pages/RulesPage';
import { ToastProvider } from './hooks/useToast';

function AppInner() {
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const navigate = useNavigate();

    const handleSearch = (q) => {
        setSearchQuery(q);
        if (q.trim()) {
            navigate('/');
        }
    };

    return (
        <div className="wsb-admin-layout">
            {/* Mobile overlay */}
            {sidebarOpen && (
                <div
                    className="wsb-sidebar-overlay"
                    onClick={() => setSidebarOpen(false)}
                />
            )}
            <Sidebar open={sidebarOpen} onClose={() => setSidebarOpen(false)} />
            <div className="wsb-admin-layout__main">
                <TopBar
                    onSearch={handleSearch}
                    onMenuToggle={() => setSidebarOpen(!sidebarOpen)}
                />
                <ContentArea>
                    <Routes>
                        <Route path="/" element={<Dashboard searchQuery={searchQuery} />} />
                        <Route path="/module/:id" element={<ModulePage />} />
                        <Route path="/rules" element={<RulesPage />} />
                        <Route path="/settings" element={<SettingsPage />} />
                        <Route path="/analytics" element={<AnalyticsPage />} />
                        <Route path="/health" element={<HealthPage />} />
                        <Route path="/size-guides" element={<SizeGuidesPage />} />
                    </Routes>
                </ContentArea>
            </div>
        </div>
    );
}

export default function App() {
    return (
        <ToastProvider>
            <HashRouter>
                <AppInner />
            </HashRouter>
        </ToastProvider>
    );
}
