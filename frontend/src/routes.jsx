import { Routes, Route } from 'react-router-dom';

import HomePage from './pages/home.jsx';
import FAQ from './pages/FAQ.jsx';
import Login from './pages/auth/Login.jsx';
import RegisterStudent from './pages/admin/RegisterStudent.jsx';
import RegisterOperator from './pages/admin/RegisterOperator.jsx';
import AttendanceLogs from './pages/admin/AttendanceLogs.jsx';
import ManageStudents from './pages/admin/ManageStudents.jsx';
import TimeConfiguration from './pages/admin/TimeConfiguration.jsx';
import LiveAttendance from './pages/admin/LiveAttendance.jsx';
import AdminPlaceholder from './pages/admin/AdminPlaceholder.jsx';
import Settings from './pages/admin/Settings.jsx';
import Concerns from './pages/admin/Concerns.jsx';
import ProtectedRoute from './components/ProtectedRoute.jsx';
import AdminDashboard from './pages/admin/AdminDashboard.jsx';
import UserDashboard from './pages/user/UserDashboard.jsx';
import AttendanceRecords from './pages/user/AttendanceRecords.jsx';
import MyAccount from './pages/user/MyAccount.jsx';
import SupportConcerns from './pages/user/SupportConcerns.jsx';
import NotFound from './pages/NotFound.jsx';

import OperatorDashboard from './pages/operator/OperatorDashboard.jsx';
import OperatorLiveAttendance from './pages/operator/OperatorLiveAttendance.jsx';
import OperatorAttendance from './pages/operator/OperatorAttendance.jsx';
import OperatorUsers from './pages/operator/OperatorUsers.jsx';
import OperatorTimeConfig from './pages/operator/OperatorTimeConfig.jsx';
import OperatorSettings from './pages/operator/OperatorSettings.jsx';
import OperatorConcerns from './pages/operator/OperatorConcerns.jsx';

export default function AppRoutes() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/faq" element={<FAQ />} />
      <Route path="/login" element={<Login />} />
      <Route path="/register-student" element={<RegisterStudent />} />
      <Route
        path="/admin/dashboard"
        element={(
          <ProtectedRoute allowRole="admin">
            <AdminDashboard />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/attendance-logs"
        element={(
          <ProtectedRoute allowRole="admin">
            <AttendanceLogs />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/live-attendance"
        element={(
          <ProtectedRoute allowRole="admin">
            <LiveAttendance />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/manage-students"
        element={(
          <ProtectedRoute allowRole="admin">
            <ManageStudents />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/register-operator"
        element={(
          <ProtectedRoute allowRole="admin">
            <RegisterOperator />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/events"
        element={(
          <ProtectedRoute allowRole="admin">
            <AdminPlaceholder
              title="Events"
              subtitle="School-wide events and calendars will be managed here."
            />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/rfid-devices"
        element={(
          <ProtectedRoute allowRole="admin">
            <AdminPlaceholder
              title="RFID Devices"
              subtitle="Register and monitor RFID readers and bridges from this section."
            />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/reports"
        element={(
          <ProtectedRoute allowRole="admin">
            <AdminPlaceholder
              title="Reports"
              subtitle="Attendance summaries and exports will appear here."
            />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/time-config"
        element={(
          <ProtectedRoute allowRole="admin">
            <TimeConfiguration />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/concerns"
        element={(
          <ProtectedRoute allowRole="admin">
            <Concerns />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/admin/settings"
        element={(
          <ProtectedRoute allowRole="admin">
            <Settings />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/user/dashboard"
        element={(
          <ProtectedRoute allowRole="user">
            <UserDashboard />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/user/attendance-records"
        element={(
          <ProtectedRoute allowRole="user">
            <AttendanceRecords />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/user/account"
        element={(
          <ProtectedRoute allowRole="user">
            <MyAccount />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/user/support"
        element={(
          <ProtectedRoute allowRole="user">
            <SupportConcerns />
          </ProtectedRoute>
        )}
      />

      {/* Operator Routes */}
      <Route
        path="/operator/dashboard"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorDashboard />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/operator/live-attendance"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorLiveAttendance />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/operator/attendance-logs"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorAttendance />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/operator/users"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorUsers />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/operator/time-config"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorTimeConfig />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/operator/settings"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorSettings />
          </ProtectedRoute>
        )}
      />
      <Route
        path="/operator/concerns"
        element={(
          <ProtectedRoute allowRole="operator">
            <OperatorConcerns />
          </ProtectedRoute>
        )}
      />

      <Route
        path="/dashboard"
        element={(
          <ProtectedRoute>
            <UserDashboard />
          </ProtectedRoute>
        )}
      />
      <Route path="*" element={<NotFound />} />
    </Routes>
  );
}
