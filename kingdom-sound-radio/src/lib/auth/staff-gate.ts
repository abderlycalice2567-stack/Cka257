import { sql } from "@/lib/db";
import { hashToken } from "./tokens";

/** Cheap check used before large uploads are read: does this session cookie belong to active staff? */
export async function isStaffSessionToken(token: string | undefined): Promise<boolean> {
  if (!token) return false;
  const rows = await sql`
    SELECT 1 FROM sessions s
      JOIN users u ON u.id = s.user_id AND u.status = 'active'
      JOIN role_permissions rp ON rp.permission_key = 'admin.access'
      JOIN user_roles ur ON ur.user_id = u.id AND ur.role_key = rp.role_key
     WHERE s.id = ${hashToken(token)} AND s.expires_at > now() LIMIT 1`;
  return rows.length > 0;
}
