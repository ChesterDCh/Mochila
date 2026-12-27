// Utilidades para que los mocks respondan con la MISMA envoltura que Laravel:
// { message, data } y, para listados paginados, el formato de Paginator de
// Laravel ({ data, current_page, last_page, per_page, total, ... }).

export const delay = (ms = 350) => new Promise((resolve) => setTimeout(resolve, ms))

export const envelope = (message, data, extra = {}) => ({ message, data, ...extra })

export function paginateArray(items, { page = 1, perPage = 15 } = {}) {
  const total = items.length
  const lastPage = Math.max(1, Math.ceil(total / perPage))
  const currentPage = Math.min(Math.max(1, Number(page) || 1), lastPage)
  const start = (currentPage - 1) * perPage
  const pageItems = items.slice(start, start + perPage)

  return {
    current_page: currentPage,
    data: pageItems,
    from: total === 0 ? null : start + 1,
    to: total === 0 ? null : start + pageItems.length,
    last_page: lastPage,
    per_page: Number(perPage),
    total,
  }
}

export class ApiError extends Error {
  constructor(message, status = 404, errors = null) {
    super(message)
    this.response = { status, data: { message, errors } }
  }
}
