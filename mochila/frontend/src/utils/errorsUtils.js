export const handleError = (error) => {
    let messages = []

    if(typeof error.violations !== 'undefined') {
        const messages = error.violations.map(v => v.message)
        messages.push(messages[0])
    }

    if(typeof error['@type'] !== 'undefined') {
        messages.push(error['hydra:description'])
    }

    if (typeof error === 'string') {
        messages.push(error)
    }
    return messages
}






export const parseApiErrors = (error) => {
    return error.response.body.violations.reduce(
        (parsedErrors, violation) => {
            parsedErrors[violation['propertyPath']] = violation['message'];
            return parsedErrors;
        }
    , {});
};


export const clearErrors = (error) => {
    if (!error) {
        return 'Ha ocurrido un error';
    }

    if (typeof error === 'string') {
        return error;
    }

    // Si la respuesta tiene un mensaje directo
    if (error.response && error.response.data) {
        const data = error.response.data;
        if (data.detail) {
            let arrayValues = data.detail.split(':');
            let result = arrayValues[arrayValues.length - 1];
            if (result.includes('Duplicate entry')) {
                let val = result.split('Duplicate entry')[1];
                return 'Este valor ya esta en uso: ' + val.split(' ')[1];
            }
            return result;
        }
        if (data.message) {
            return data.message;
        }
        // Si la respuesta es un string (algunos backends lo hacen)
        if (typeof data === 'string') {
            return data;
        }
    }

    if (error.message) {
        return error.message;
    }

    return 'Ha ocurrido un error';
};