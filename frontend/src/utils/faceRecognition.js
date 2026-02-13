import * as faceapi from 'face-api.js'

let modelsLoaded = false

export async function loadModels() {
  if (modelsLoaded) return
  
  try {
    // Use CDN for reliable model loading (works both web and Capacitor with internet)
    // CDN hosts non-quantized, fully compatible models
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/model'
    
    console.log('Loading models from CDN:', MODEL_URL)
    
    console.log('Loading TinyFaceDetector...')
    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL)
    console.log('✓ TinyFaceDetector loaded')
    
    console.log('Loading FaceLandmark68Net...')
    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL)
    console.log('✓ FaceLandmark68Net loaded')
    
    console.log('Loading FaceRecognitionNet...')
    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
    console.log('✓ FaceRecognitionNet loaded')
    
    modelsLoaded = true
    console.log('✅ All face recognition models loaded successfully from CDN')
  } catch (error) {
    console.error('❌ Error loading face recognition models:', error)
    modelsLoaded = false
    throw error
  }
}

export async function detectFace(imageElement) {
  if (!modelsLoaded) {
    await loadModels()
  }

  try {
    const detection = await faceapi
      .detectSingleFace(imageElement, new faceapi.TinyFaceDetectorOptions())
      .withFaceLandmarks()
      .withFaceDescriptor()

    return detection
  } catch (error) {
    console.error('Error detecting face:', error)
    throw error
  }
}

export async function compareFaces(descriptor1, descriptor2, threshold = 0.6) {
  if (!descriptor1 || !descriptor2) return { match: false, distance: 1 }

  const distance = faceapi.euclideanDistance(descriptor1, descriptor2)
  const match = distance < threshold
  const confidence = Math.max(0, Math.min(100, (1 - distance) * 100))

  return {
    match,
    distance,
    confidence: Math.round(confidence)
  }
}

export async function extractFaceDescriptor(imageElement) {
  const detection = await detectFace(imageElement)
  
  if (!detection) {
    throw new Error('No face detected in image')
  }

  return Array.from(detection.descriptor)
}

export async function registerFace(videoElement) {
  try {
    const detection = await detectFace(videoElement)
    
    if (!detection) {
      return { success: false, message: 'Wajah tidak terdeteksi' }
    }

    const descriptor = Array.from(detection.descriptor)
    
    return {
      success: true,
      descriptor,
      message: 'Wajah berhasil didaftarkan'
    }
  } catch (error) {
    console.error('Error registering face:', error)
    return {
      success: false,
      message: 'Gagal mendaftarkan wajah'
    }
  }
}

export async function verifyFace(videoElement, storedDescriptor, threshold = 0.6) {
  try {
    const detection = await detectFace(videoElement)
    
    if (!detection) {
      return {
        success: false,
        match: false,
        message: 'Wajah tidak terdeteksi'
      }
    }

    const currentDescriptor = detection.descriptor
    const comparison = await compareFaces(
      currentDescriptor,
      new Float32Array(storedDescriptor),
      threshold
    )

    return {
      success: true,
      match: comparison.match,
      confidence: comparison.confidence,
      message: comparison.match 
        ? `Wajah cocok (${comparison.confidence}%)` 
        : 'Wajah tidak cocok'
    }
  } catch (error) {
    console.error('Error verifying face:', error)
    return {
      success: false,
      match: false,
      message: 'Gagal memverifikasi wajah'
    }
  }
}
