export const roles = {
  ROLE_ADMIN: 'admin',
  ROLE_MODERATOR: 'moderator',
  ROLE_CLIENT: 'client',
}

export const roles_ui_text = {
  ROLE_ADMIN_TEXT: 'Administrador',
  ROLE_MODERATOR_TEXT: 'Moderador',
  ROLE_CLIENT_TEXT: 'Cliente',
}

export const daysOfWeek = [
  { value: 'MONDAY', label: 'Lunes' },
  { value: 'TUESDAY', label: 'Martes' },
  { value: 'WEDNESDAY', label: 'Miércoles' },
  { value: 'THURSDAY', label: 'Jueves' },
  { value: 'FRIDAY', label: 'Viernes' },
  { value: 'SATURDAY', label: 'Sábado' },
  { value: 'SUNDAY', label: 'Domingo' }
];
export const periods =[
  { value: 'WEEKLY', label: 'Semanal' },
  { value: 'FORTNIGHTLY', label: 'Quincenal' },
  { value: 'MONTHLY', label: 'Mensual' },

]


export const roles_options = [
  { label: 'Administrador', value: 'admin' },
  { label: 'CRM Rueda', value: 'rueda' },
  { label: 'Otros', value: 'otros' },
]

export const unplanned_task_status = {
  TASK_PENDING: 'pending',
  TASK_PROCESSED: 'processed',
  TASK_FINISHED: 'finished'
}

export const unplanned_task_status_options = [
  { label: 'Pendiente', value: 'pending' },
  { label: 'Procesada', value: 'processed' },
  { label: 'Terminada', value: 'finished' },
]

export const planned_task_status = {
  TASK_PENDING: 'pending',
  TASK_FINISHED: 'finished'
}

export const planned_task_status_options = [
  { label: 'Pendiente', value: 'pending' },
  { label: 'Terminado', value: 'finished' },
]

export const daily_registers_status = {
  REGISTER_PENDING: 'pending',
  REGISTER_PROCESSED: 'processed',
  REGISTER_FINISHED: 'finished'
}

export const daily_registers_status_options = [
  { label: 'Pendiente', value: 'pending' },
  { label: 'Tramitado', value: 'processed' },
  { label: 'Solucionado', value: 'finished' },
]

export const PHONE_NUMBER_PREFIXES = [
  { value: '34', label: '+34' }, // <-- set first option as default
]

export const COUNTRIES_WITH_REGIONS = ["España", "Portugal"];

// Colores para los países en la vista de calendario
export const calendarCountryViewColor = {
  'España': '#f3b413',        // Amarillo (color de españa)
  'Holanda': '#FF6B35',        // Naranja (color de la casa real holandesa)
  'Alemania': '#000000',       // Negro (color de la bandera alemana)
  'OCM': '#9C27B0',            // Morado (para destacar países fuera UE)
  'USA': '#1E88E5',            // Azul (color de la bandera USA)
  'UE': '#38ef10',             // Verde (color de las estrellas de la UE)
};