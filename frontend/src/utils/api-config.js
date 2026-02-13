// API Configuration Helper

// Get API Base URL from environment
export const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8080'
export const API_URL = import.meta.env.VITE_API_URL || `${API_BASE_URL}/api`

// Helper to construct full URL for uploaded files (images, documents, etc)
export const getFileUrl = (filePath) => {
  if (!filePath) return ''
  
  // If already a full URL (starts with http/data), return as is
  if (filePath.startsWith('http') || filePath.startsWith('data:')) {
    return filePath
  }
  
  // Otherwise, prepend base URL
  return `${API_BASE_URL}/${filePath}`
}

// Helper to get asset URL
export const getAssetUrl = (assetPath) => {
  return getFileUrl(assetPath)
}

export default {
  API_BASE_URL,
  API_URL,
  getFileUrl,
  getAssetUrl
}
