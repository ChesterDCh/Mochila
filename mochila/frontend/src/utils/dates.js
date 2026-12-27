export const formatDate = (date) => {
  if(!date) return ''
  const d = date.toLocaleString().split('T')[0]
  return d.split('-').reverse().join('/')
}

export const formatDateTime = (dateTime) => {
  if(!dateTime) return ''
  const arr = dateTime.toLocaleString().split('T')
  const date = arr[0].split('-').reverse().join('/')
  if(typeof arr[1] === 'undefined') return date
  const time = arr[1].slice(0, 5)
  return `${date} | ${time}`
}

export const formatNotificationDate = (dateTime) => {
  const today = new Date()
  const notification = new Date(dateTime)
  const todayDay = today.getDate()
  const notificationDay = notification.getDate()

  if (isSameYearAndMonth(today, notification)) {
    if (todayDay === notificationDay) {
      const hoursDiff = calcHoursDiff(today, notification)
      return hoursDiff === 0
        ? 'hace un momento'
        : hoursDiff === 1 ? 'hace 1 hora' : `hace ${hoursDiff} horas`
    } else if (todayDay - 1 === notificationDay) {
      return 'ayer'
    } else if (todayDay - 2 === notificationDay) {
      return 'hace 2 días'
    } else if (todayDay - 3 === notificationDay) {
      return 'hace 3 días'
    } else if (todayDay - 4 === notificationDay) {
      return 'hace 4 días'
    } else if (todayDay - 5 === notificationDay) {
      return 'hace 5 días'
    } else if (todayDay - 6 === notificationDay) {
      return 'hace 6 días'
    } else if (todayDay - 7 === notificationDay) {
      return 'hace una semana'
    }
  }

  return formatDate(dateTime)

}

const isSameYearAndMonth = (today, notification) => {
  return today.getFullYear() === notification.getFullYear() && today.getMonth() === notification.getMonth()
}

const calcHoursDiff = (today, notification) => {
  return today.getHours() - notification.getHours()
}