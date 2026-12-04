window.readUserResponse = async function (response, fallback = 'Something went wrong. Please try again.') {
  try {
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.toLowerCase().includes('json')) throw new Error('Unexpected response format.');
    const data = await response.json();
    if (!data || typeof data !== 'object') throw new Error('Unexpected response format.');
    return data;
  } catch {
    throw new Error(fallback);
  }
};

window.userFacingError = function (error, fallback = 'Something went wrong. Please try again.') {
  const message = typeof error === 'string' ? error : String(error?.message || '');
  if (!message || message === 'Failed to fetch' || message === 'NetworkError when attempting to fetch resource.') {
    return message ? 'We could not connect. Check your internet connection and try again.' : fallback;
  }

  const technicalDetails = /\b(?:php|mysql|sqlstate|codeigniter|exception|stack trace|fatal error|parse error|warning|notice|systempath|apppath|vendor|undefined|uncaught|databaseexception|invalidargumentexception|call to)\b|\.php\b|[A-Z]:\\|unexpected token|not valid json|<!doctype|<html[\s>]/i;
  return technicalDetails.test(message) ? fallback : message;
};
