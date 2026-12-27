export const formatPhoneNumber = (number) => {
  if(!number){
    return ''
  }
  return '+' + number.replace(/(\d{2})(\d{3})(\d{2})(.*)/, '$1 $2 $3 $4')
}