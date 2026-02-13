import api from './api'

export const faceService = {
  /**
   * Update face data for current user
   * @param {Array<number>} faceDescriptor - Face descriptor array from face-api.js
   * @returns {Promise}
   */
  async updateFaceData(faceDescriptor) {
    const response = await api.post('/auth/update-face-data', {
      face_data: JSON.stringify(faceDescriptor)
    })
    return response.data
  },

  /**
   * Verify face against stored face data
   * @param {Array<number>} faceDescriptor - Face descriptor to verify
   * @returns {Promise}
   */
  async verifyFace(faceDescriptor) {
    const response = await api.post('/auth/verify-face', {
      face_descriptor: JSON.stringify(faceDescriptor)
    })
    return response.data
  }
}
