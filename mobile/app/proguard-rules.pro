# Rules for R8, which shrinks and renames the code of the release build.
# Retrofit, OkHttp, kotlinx.serialization, Compose and AndroidX ship their own rules inside
# their jars: only what is specific to this application is written here.

# Retrofit builds the HTTP calls from the TriageApi interface at run time: it reads the
# annotations, the parameter annotations and the generic return types (Response<Unit>,
# suspend functions) by reflection.
-keepattributes Signature, InnerClasses, EnclosingMethod, Exceptions
-keepattributes RuntimeVisibleAnnotations, RuntimeVisibleParameterAnnotations, AnnotationDefault
-keep,allowobfuscation,allowshrinking class kotlin.coroutines.Continuation
-keep,allowobfuscation,allowshrinking class retrofit2.Response

# The API package: the TriageApi interface and the JSON objects. The Retrofit converter asks
# kotlinx.serialization for the serializer of a type at run time, which finds it by name.
# The package is small, so it is kept whole rather than member by member.
-keep class fr.triage.mobile.core.api.** { *; }
