// Mobile Utilities for Capacitor
import { Capacitor } from '@capacitor/core'
import { Camera, CameraResultType, CameraSource } from '@capacitor/camera'
import { Geolocation } from '@capacitor/geolocation'
import { StatusBar, Style } from '@capacitor/status-bar'
import { SplashScreen } from '@capacitor/splash-screen'
import { App } from '@capacitor/app'
import { Network } from '@capacitor/network'
import { Preferences } from '@capacitor/preferences'

// Check if running on native platform
export const isNative = () => {
  return Capacitor.isNativePlatform()
}

export const getPlatform = () => {
  return Capacitor.getPlatform()
}

// Camera Utilities
export const takePhoto = async () => {
  try {
    const photo = await Camera.getPhoto({
      quality: 90,
      allowEditing: true,
      resultType: CameraResultType.DataUrl,
      source: CameraSource.Camera
    })
    return photo.dataUrl
  } catch (error) {
    console.error('Error taking photo:', error)
    throw error
  }
}

export const pickImage = async () => {
  try {
    const image = await Camera.getPhoto({
      quality: 90,
      allowEditing: true,
      resultType: CameraResultType.DataUrl,
      source: CameraSource.Photos
    })
    return image.dataUrl
  } catch (error) {
    console.error('Error picking image:', error)
    throw error
  }
}

// Geolocation Utilities
export const getCurrentPosition = async () => {
  try {
    const position = await Geolocation.getCurrentPosition({
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    })
    return {
      latitude: position.coords.latitude,
      longitude: position.coords.longitude,
      accuracy: position.coords.accuracy,
      timestamp: position.timestamp
    }
  } catch (error) {
    console.error('Error getting position:', error)
    throw error
  }
}

export const watchPosition = (callback) => {
  return Geolocation.watchPosition(
    {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    },
    callback
  )
}

// Status Bar Utilities
export const setStatusBarStyle = async (isDark = false) => {
  if (!isNative()) return
  
  try {
    await StatusBar.setStyle({
      style: isDark ? Style.Dark : Style.Light
    })
  } catch (error) {
    console.error('Error setting status bar style:', error)
  }
}

export const setStatusBarColor = async (color) => {
  if (!isNative() || getPlatform() !== 'android') return
  
  try {
    await StatusBar.setBackgroundColor({ color })
  } catch (error) {
    console.error('Error setting status bar color:', error)
  }
}

// Splash Screen Utilities
export const hideSplashScreen = async () => {
  try {
    await SplashScreen.hide()
  } catch (error) {
    console.error('Error hiding splash screen:', error)
  }
}

// App State Utilities
export const addAppStateListener = (callback) => {
  if (!isNative()) return () => {}
  
  return App.addListener('appStateChange', callback)
}

export const addBackButtonListener = (callback) => {
  if (!isNative()) return () => {}
  
  return App.addListener('backButton', callback)
}

// Network Utilities
export const getNetworkStatus = async () => {
  try {
    const status = await Network.getStatus()
    return {
      connected: status.connected,
      connectionType: status.connectionType
    }
  } catch (error) {
    console.error('Error getting network status:', error)
    return { connected: true, connectionType: 'unknown' }
  }
}

export const addNetworkListener = (callback) => {
  return Network.addListener('networkStatusChange', callback)
}

// Preferences (Storage) Utilities
export const setPreference = async (key, value) => {
  try {
    await Preferences.set({
      key,
      value: JSON.stringify(value)
    })
  } catch (error) {
    console.error('Error setting preference:', error)
    throw error
  }
}

export const getPreference = async (key) => {
  try {
    const { value } = await Preferences.get({ key })
    return value ? JSON.parse(value) : null
  } catch (error) {
    console.error('Error getting preference:', error)
    return null
  }
}

export const removePreference = async (key) => {
  try {
    await Preferences.remove({ key })
  } catch (error) {
    console.error('Error removing preference:', error)
    throw error
  }
}

export const clearPreferences = async () => {
  try {
    await Preferences.clear()
  } catch (error) {
    console.error('Error clearing preferences:', error)
    throw error
  }
}

// Haptic Feedback (if device supports)
export const hapticImpact = async (style = 'medium') => {
  if (!isNative()) return
  
  try {
    const { Haptics, ImpactStyle } = await import('@capacitor/haptics')
    let impactStyle = ImpactStyle.Medium
    
    if (style === 'light') impactStyle = ImpactStyle.Light
    if (style === 'heavy') impactStyle = ImpactStyle.Heavy
    
    await Haptics.impact({ style: impactStyle })
  } catch (error) {
    // Haptics might not be available
    console.log('Haptics not available')
  }
}

export const hapticVibrate = async () => {
  if (!isNative()) return
  
  try {
    const { Haptics } = await import('@capacitor/haptics')
    await Haptics.vibrate()
  } catch (error) {
    console.log('Haptics not available')
  }
}

// Share Utilities
export const share = async (title, text, url) => {
  try {
    const { Share } = await import('@capacitor/share')
    await Share.share({
      title,
      text,
      url,
      dialogTitle: 'Bagikan'
    })
  } catch (error) {
    console.error('Error sharing:', error)
    throw error
  }
}

export default {
  isNative,
  getPlatform,
  takePhoto,
  pickImage,
  getCurrentPosition,
  watchPosition,
  setStatusBarStyle,
  setStatusBarColor,
  hideSplashScreen,
  addAppStateListener,
  addBackButtonListener,
  getNetworkStatus,
  addNetworkListener,
  setPreference,
  getPreference,
  removePreference,
  clearPreferences,
  hapticImpact,
  hapticVibrate,
  share
}
