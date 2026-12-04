import React, { Suspense, lazy } from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AuthProvider, useAuth } from '@/lib/auth';
import { ThemeProvider } from '@/lib/theme';
import { Skeleton } from '@/components/ui/Primitives';
import { HomePage } from '@/features/site/HomePage';
import { RoomsPage } from '@/features/site/RoomsPage';
import { AboutPage, DiningPage, EventsPage, GalleryPage, OffersPage, SpaPage } from '@/features/site/ExplorePages';
import { BookingPage } from '@/features/site/BookingPage';
import { AuthPage } from '@/features/auth/AuthPage';

const PropertyDashboardPage = lazy(() => import('@/features/dashboard/PropertyDashboardPage').then((m) => ({ default: m.PropertyDashboardPage })));
const KioskPage = lazy(() => import('@/features/site/KioskPage').then((m) => ({ default: m.KioskPage })));
const GuestPortalPage = lazy(() => import('@/features/guest/GuestPortalPage').then((m) => ({ default: m.GuestPortalPage })));
const SecurityPage = lazy(() => import('@/features/auth/SecurityPage').then((m) => ({ default: m.SecurityPage })));
const FrontDeskPage = lazy(() => import('@/features/staff/FrontDeskPage').then((m) => ({ default: m.FrontDeskPage })));
const HousekeepingPage = lazy(() => import('@/features/staff/HousekeepingPage').then((m) => ({ default: m.HousekeepingPage })));
const RestaurantPage = lazy(() => import('@/features/staff/RestaurantPage').then((m) => ({ default: m.RestaurantPage })));
const MaintenancePage = lazy(() => import('@/features/staff/MaintenancePage').then((m) => ({ default: m.MaintenancePage })));
const OperationsHubPage = lazy(() => import('@/features/staff/OperationsHubPage').then((m) => ({ default: m.OperationsHubPage })));
const ManagementDashboardPage = lazy(() => import('@/features/management/ManagementDashboardPage').then((m) => ({ default: m.ManagementDashboardPage })));
const AdminConsolePage = lazy(() => import('@/features/admin/AdminConsolePage').then((m) => ({ default: m.AdminConsolePage })));
const WebsiteCmsPage = lazy(() => import('@/features/admin/WebsiteCmsPage').then((m) => ({ default: m.WebsiteCmsPage })));

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 10000,
      retry: 1,
    },
  },
});

function ProtectedRoute({
  permission,
  roles,
  children,
}: {
  permission?: string;
  roles?: string[];
  children: React.ReactNode;
}) {
  const { user, loading, hasPermission, hasRole } = useAuth();

  if (loading) {
    return (
      <div className="p-10">
        <Skeleton className="h-48 w-full" />
      </div>
    );
  }

  if (!user) {
    return <Navigate to="/login" replace />;
  }

  if (roles && !hasRole(roles) && !hasRole('admin')) {
    return <Navigate to="/" replace />;
  }

  if (permission && !hasPermission(permission)) {
    return <Navigate to="/" replace />;
  }

  return <>{children}</>;
}

export default function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ThemeProvider>
        <AuthProvider>
          <BrowserRouter>
            <Suspense
              fallback={
                <div className="p-12">
                  <Skeleton className="h-64 w-full" />
                </div>
              }
            >
              <Routes>
                <Route path="/" element={<HomePage />} />
                <Route path="/rooms" element={<RoomsPage />} />
                <Route path="/dining" element={<DiningPage />} />
                <Route path="/spa" element={<SpaPage />} />
                <Route path="/events" element={<EventsPage />} />
                <Route path="/offers" element={<OffersPage />} />
                <Route path="/gallery" element={<GalleryPage />} />
                <Route path="/about" element={<AboutPage />} />
                <Route path="/book" element={<BookingPage />} />
                <Route path="/kiosk" element={<KioskPage />} />
                <Route path="/login" element={<AuthPage />} />

                <Route
                  path="/dashboard"
                  element={
                    <ProtectedRoute>
                      <PropertyDashboardPage />
                    </ProtectedRoute>
                  }
                />

                <Route
                  path="/guest"
                  element={
                    <ProtectedRoute roles={['guest', 'admin']}>
                      <GuestPortalPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/security"
                  element={
                    <ProtectedRoute>
                      <SecurityPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/staff/front-desk"
                  element={
                    <ProtectedRoute permission="bookings.view_any">
                      <FrontDeskPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/staff/housekeeping"
                  element={
                    <ProtectedRoute permission="housekeeping.view">
                      <HousekeepingPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/staff/restaurant"
                  element={
                    <ProtectedRoute permission="dining.manage_kitchen">
                      <RestaurantPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/staff/maintenance"
                  element={
                    <ProtectedRoute permission="maintenance.view">
                      <MaintenancePage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/staff/operations"
                  element={
                    <ProtectedRoute permission="staff.view">
                      <OperationsHubPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/management"
                  element={
                    <ProtectedRoute permission="reports.view">
                      <ManagementDashboardPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/cms"
                  element={
                    <ProtectedRoute permission="cms.manage">
                      <WebsiteCmsPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="/admin"
                  element={
                    <ProtectedRoute roles={['admin']}>
                      <AdminConsolePage />
                    </ProtectedRoute>
                  }
                />
                <Route path="*" element={<Navigate to="/" replace />} />
              </Routes>
            </Suspense>
          </BrowserRouter>
        </AuthProvider>
      </ThemeProvider>
    </QueryClientProvider>
  );
}
