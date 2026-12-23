import React, { useState } from 'react';
import { HashRouter, Routes, Route, Navigate } from 'react-router-dom';
import Sidebar from './components/Layout/Sidebar';
import TopBar from './components/Layout/TopBar';
import ContentArea from './components/Layout/ContentArea';
import Dashboard from './pages/Dashboard';
import ModulePage from './pages/ModulePage';
import SettingsPage from './pages/SettingsPage';
import AnalyticsPage from './pages/AnalyticsPage';
import HealthPage from './pages/HealthPage';
import SizeGuidesPage from './pages/SizeGuidesPage';
import SetupPage from './pages/SetupPage';
import RulesPage from './pages/RulesPage';
import { ToastProvider } from './hooks/useToast';

function AppInner() {
    const [sidebarOpen, setSidebarOpen] = useState(false);

    return (
        <div className="wsb-admin-layout">
            {sidebarOpen && (
                <div className="wsb-sidebar-overlay" onClick={() => setSidebarOpen(false)} />
            )}
            <Sidebar open={sidebarOpen} onClose={() => setSidebarOpen(false)} />
            <div className="wsb-admin-layout__main">
                <TopBar onMenuToggle={() => setSidebarOpen(!sidebarOpen)} />
                <ContentArea>
                    <Routes>
                        <Route path="/" element={<Dashboard />} />
                        <Route path="/module/:id" element={<ModulePage />} />
                        <Route path="/rules" element={<RulesPage />} />
                        <Route path="/setup" element={<SetupPage />} />
                        <Route path="/settings" element={<SettingsPage />} />
                        <Route path="/analytics" element={<AnalyticsPage />} />
                        <Route path="/health" element={<HealthPage />} />
                        <Route path="/size-guides" element={<SizeGuidesPage />} />
                        {/* Old or mistyped address: the dashboard, not a blank page. */}
                        <Route path="*" element={<Navigate to="/" replace />} />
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
