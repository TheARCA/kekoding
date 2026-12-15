import { Navigate, useLocation } from 'react-router-dom';
import { useSession } from './session';

export function RequireAccount({ children }) {
  const token = useSession((state) => state.token);
  const user = useSession((state) => state.user);
  const location = useLocation();
  if (!token) return <Navigate to="/login" replace state={{ from: location.pathname + location.search + location.hash }} />;
  if (user?.email_verified === false) return <Navigate to="/verify-email" replace state={{ from: location.pathname + location.search + location.hash }} />;
  return children;
}
