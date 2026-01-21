package com.ovenfresh.mms

import android.app.Application
import dagger.hilt.android.HiltAndroidApp

/**
 * OvenFresh MMS Application
 * Factory-grade Bakery/Restaurant ERP Mobile App
 */
@HiltAndroidApp
class OvenFreshApp : Application() {
    
    override fun onCreate() {
        super.onCreate()
        instance = this
    }
    
    companion object {
        lateinit var instance: OvenFreshApp
            private set
    }
}

