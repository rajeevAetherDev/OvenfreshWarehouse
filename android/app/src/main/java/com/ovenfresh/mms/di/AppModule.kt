package com.ovenfresh.mms.di

import android.content.Context
import com.ovenfresh.mms.data.local.SessionManager
import com.ovenfresh.mms.hardware.HardwareManager
import dagger.Module
import dagger.Provides
import dagger.hilt.InstallIn
import dagger.hilt.android.qualifiers.ApplicationContext
import dagger.hilt.components.SingletonComponent
import javax.inject.Singleton

@Module
@InstallIn(SingletonComponent::class)
object AppModule {
    
    @Provides
    @Singleton
    fun provideHardwareManager(sessionManager: SessionManager): HardwareManager {
        return HardwareManager(sessionManager)
    }
}

