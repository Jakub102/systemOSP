package pl.osp.alarmsound

import android.content.Intent
import androidx.core.content.ContextCompat
import expo.modules.kotlin.modules.Module
import expo.modules.kotlin.modules.ModuleDefinition

class AlarmSoundModule : Module() {
  override fun definition() = ModuleDefinition {
    Name("AlarmSound")

    Function("start") {
      val context = appContext.reactContext ?: return@Function false
      ContextCompat.startForegroundService(
        context,
        Intent(context, AlarmSoundService::class.java),
      )
      true
    }

    Function("stop") {
      val context = appContext.reactContext ?: return@Function false
      context.stopService(Intent(context, AlarmSoundService::class.java))
      true
    }
  }
}
