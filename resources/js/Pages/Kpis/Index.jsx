import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';
import KpiSection from '@/Components/Dashboard/KpiSection';

export default function Index({ kpis = [], kpiCategories = [], kpiPeriods = [], selectedPeriodId = null }) {
    const { user } = usePage().props.auth;
    const canManage = ['super_admin', 'manager_spi'].includes(user?.role) || !!user?.is_pjs;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-bold text-gray-900 leading-tight">Target & Capaian KPI SPI</h2>
                    <p className="text-xs text-gray-500 mt-0.5">
                        Pengelolaan indikator kinerja kunci tahunan dan monitoring realisasi capaian pengawasan
                    </p>
                </div>
            }
        >
            <Head title="Target & Capaian KPI - SPI PT BSP" />

            <div className="space-y-6">
                <KpiSection
                    kpis={kpis}
                    canManage={canManage}
                    kpiCategories={kpiCategories}
                    kpiPeriods={kpiPeriods}
                    selectedPeriodId={selectedPeriodId}
                />
            </div>
        </AuthenticatedLayout>
    );
}

