import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext.jsx';

export default function ProtectedRoute({ children, allowRole = null }) {
  const { isAuthenticated, user, authLoading } = useAuth();

  if (authLoading) {
    return <div>Checking session...</div>;
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  if (allowRole && user?.role !== allowRole) {
    // Dual-role: allow 'user' to access operator routes if they have operator_data
    if ((allowRole === 'operator' || allowRole === 'user') && user?.role === 'user' && user?.operator) {
      return children;
    }
    const fallback = user?.role === 'admin'
      ? '/admin/dashboard'
      : '/user/dashboard';
    return <Navigate to={fallback} replace />;
  }

  return children;
}
