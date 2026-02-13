import { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.casandrahrms.app',
  appName: 'Casandra HRMS',
  webDir: 'dist',
  server: {
    // For development - use HTTP scheme to allow HTTP API calls
    androidScheme: 'http',
    iosScheme: 'http',
    hostname: 'localhost',
    cleartext: true,
    // Allow access to local development server
    allowNavigation: ['http://192.168.1.8:8080', 'http://localhost:8080']
  },
  plugins: {
    SplashScreen: {
      launchShowDuration: 2000,
      launchAutoHide: true,
      backgroundColor: '#1976D2',
      androidSplashResourceName: 'splash',
      androidScaleType: 'CENTER_CROP',
      showSpinner: true,
      androidSpinnerStyle: 'large',
      iosSpinnerStyle: 'small',
      spinnerColor: '#FFFFFF',
      splashFullScreen: true,
      splashImmersive: true
    },
    StatusBar: {
      style: 'dark',
      backgroundColor: '#1976D2'
    },
    PushNotifications: {
      presentationOptions: ['badge', 'sound', 'alert']
    },
    Camera: {
      saveToGallery: true
    },
    Geolocation: {
      requestPermissions: true
    }
  },
  android: {
    buildOptions: {
      keystorePath: undefined,
      keystoreAlias: undefined
    }
  },
  ios: {
    contentInset: 'always'
  }
};

export default config;
