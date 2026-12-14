
pipeline {

    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
    }

    environment {
        APP_HOST = 'http://52.207.235.141/'
        APP_USER = 'deploy'
        APP_PATH = '/var/www/html/myapp'
    }

    stages {

        stage('Checkout') {
            steps {
                checkout scm

                echo 'Source code downloaded'
            }
        }

        stage('PHP Validation') {
            steps {
                sh '''
                    echo "Checking PHP syntax"

                    find . -type f -name "*.php" \
                      -not -path "./.git/*" \
                      -not -path "./vendor/*" \
                      -print0 | xargs -0 -r -n1 php -l
                '''
            }
        }

        stage('Deploy Application') {
            steps {

                sshagent(credentials: ['app-server-ssh']) {

                    sh '''
                        rsync -az --delete \
                          --exclude='.git/' \
                          --exclude='.env' \
                          --exclude='uploads/' \
                          --exclude='storage/' \
                          --exclude='config/secrets.php' \
                          ./ ${APP_USER}@${APP_HOST}:${APP_PATH}/

                        echo "Files deployed successfully"
                    '''
                }
            }
        }

        stage('Verify Deployment') {
            steps {

                sshagent(credentials: ['app-server-ssh']) {

                    sh '''
                        ssh ${APP_USER}@${APP_HOST} \
                          "test -f ${APP_PATH}/index.php"

                        echo "Application deployment verified"
                    '''
                }
            }
        }
    }

    post {

        success {
            echo 'CI/CD deployment successful'
        }

        failure {
            echo 'CI/CD deployment failed'
        }
    }
}
triggers {
    pollSCM('H/2 * * * *')
}
