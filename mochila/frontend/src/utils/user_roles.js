import { roles, roles_ui_text } from "@/utils/constants";

const { ROLE_ADMIN, ROLE_RUEDA, ROLE_OTROS } = roles
const { ROLE_ADMIN_TEXT, ROLE_RUEDA_TEXT, ROLE_OTROS_TEXT } = roles_ui_text

export const getRoleByType = (type) => {
  if (type === ROLE_ADMIN) return ROLE_ADMIN_TEXT
  else if (type === ROLE_RUEDA) return ROLE_RUEDA_TEXT
  else if (type === ROLE_OTROS) return ROLE_OTROS_TEXT
  return ROLE_OTROS_TEXT
}