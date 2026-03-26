import React from 'react';
import { HashRouter, Routes, Route } from 'react-router-dom';
import Sidebar from './components/Layout/Sidebar';
import TopBar from './components/Layout/TopBar';
import ContentArea from './components/Layout/ContentArea';
import Dashboard from './pages/Dashboard';
import ModulePage from './pages/ModulePage';
import SettingsPage from './pages/SettingsPage';
import AnalyticsPage from './pages/AnalyticsPage';
import HealthPage from './pages/HealthPage';
import SizeGuidesPage from './pages/SizeGuidesPage';
import FAQManagerPage from './pages/FAQManagerPage';
import RulesPage from './pages/RulesPage';
import APlusPage from './pages/APlusPage';
import { ToastProvider } from './hooks/useToast';

export default function App() {
    return (
        <ToastProvider>
            <HashRouter>
                <div className="wsb-admin-layout">
                    <Sidebar />
                    <div className="wsb-admin-layout__main">
                        <TopBar />
                        <ContentArea>
                            <Routes>
                                <Route path="/" element={<Dashboard />} />
                                <Route path="/module/:id" element={<ModulePage />} />
                                <Route path="/rules" element={<RulesPage />} />
                                <Route path="/settings" element={<SettingsPage />} />
                                <Route path="/analytics" element={<AnalyticsPage />} />
                                <Route path="/health" element={<HealthPage />} />
                                <Route path="/size-guides" element={<SizeGuidesPage />} />
                                <Route path="/faq" element={<FAQManagerPage />} />
                                <Route path="/aplus" element={<APlusPage />} />
                            </Routes>
                        </ContentArea>
                    </div>
                </div>
            </HashRouter>
        </ToastProvider>
    );
}
